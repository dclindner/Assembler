<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Contracts\DirectiveContext;
use App\Assembler\Contracts\InstructionContext;
use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Handlers\DataHandler;
use App\Assembler\Handlers\Directives\DirectiveDispatcher;
use App\Assembler\Handlers\GlobalLabelHandler;
use App\Assembler\Handlers\Instructions\InstructionDispatcher;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\LocalLabelHandler;
use App\Assembler\Handlers\Parsers\OperandParser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;
use Closure;

/**
 * Parser Class
 * 
 * This class is responsible for parsing the candidate file into Directive, Instructions
 * (with their respective operands), Data, and Labels with their references.  It 
 * orchestrates the parsing process with explicit handlers.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Parser implements ParserCommands, DirectiveContext, InstructionContext
{
    const bool PROCESSED = true;
    const bool NOTPROCESSED = false;

    public ParseResults $results;
    
    private string $currentLine;

    private int $currentRow;
    
    private int $currentScopeId;

    private bool $dataState;

    private bool $debug;

    private bool $importActive;
    
    private int $lineCount;
    
    /** @var string[] */
    private array $lines;

    private bool $showResults;

    /** @var array<int,int> */
    private array $scopeStack;

    private bool $srcListing;

    private DirectiveDispatcher $directiveDispatcher;

    private InstructionDispatcher $instructionDispatcher;

    private DataHandler $dataHandler;

    private GlobalLabelHandler $globalLabelHandler;

    private LabelHandler $labelHandler;

    private LocalLabelHandler $localLabelHandler;

    private OperandParser $operandParser;

    public function __construct(private Config $config)
    {
        $this->currentRow = 1;
        $this->lines = [];
        $this->lineCount = 0;

        $this->results = new ParseResults();
        $this->results->state = "Parsing";
        $this->results->inputFile = $this->config->inputFile;
        $this->results->outputFileName = $this->config->outputFileName;
        $this->results->workingDirectory = $this->config->workingDirectory;

        // Set-up the first two import spaces.
        $this->results->imports[0] = "<Reserved> - Global Scope";
        $this->results->imports[1] = $this->config->inputFile;

        $this->debug = $this->config->debug;
        $this->showResults = $this->config->showResults;
        $this->srcListing = $this->config->srcListing;

        $this->scopeStack = [1];    // Add the scope of the main assembly file.
        $this->currentScopeId = 1;
        $this->importActive = false;
        $this->dataState = false;

        $this->labelHandler = new LabelHandler($this->results->labels);
        $this->labelHandler->setContext($this->determineLocalId());

        $this->operandParser = new OperandParser($this->labelHandler);

        $this->directiveDispatcher = new DirectiveDispatcher(new DirectiveServices(
            $this->labelHandler, 
            $this->operandParser, 
            $this 
        ));

        $this->dataHandler = new DataHandler(new DirectiveServices(
            $this->labelHandler,
            $this->operandParser,
            $this
        ));

        $this->globalLabelHandler = new GlobalLabelHandler(new DirectiveServices(
            $this->labelHandler,
            $this->operandParser,
            $this
        ));

        $this->localLabelHandler = new LocalLabelHandler(new DirectiveServices(
            $this->labelHandler,
            $this->operandParser,
            $this
        ));

        $this->instructionDispatcher = new InstructionDispatcher(new InstructionServices(
            $this->labelHandler,
            $this->operandParser,
            $this
        ));
    }

    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->debug) {
            $message = $provider();
            echo 'DEBUG: Parser: Line: ' . $this->currentRow . ': ' . $message;
        }
    }

    /**
     * Error Log
     */
    private function errorLog(string $message): void
    {
        $this->results->errors++;
        echo 'ERROR: Line: ' . $this->currentRow . ': ' . $message;
    }

    /**
     * Warning Log
     *
     * @param string $message
     * @return void
     */
    private function warningLog(string $message): void
    {
        echo 'WARNING: Line: ' . $this->currentRow . ': ' . $message;
    }

    /**
     * Primary Parsing Method - Controlling Parsing Flow
     */
    public function parse(string $fileContents): ParseResults
    {
        $this->lines = $this->getLines($fileContents);
        $this->lineCount = count($this->lines);

        while ($this->currentRow <= $this->lineCount) {

            $this->currentLine = $this->lines[$this->currentRow - 1];

            if ($this->skipWhiteSpace()) {
                $this->currentRow++;
                continue;
            }

            // Check for Directive
            if ($this->processDirective($this->currentLine)) {
                $this->currentRow++;
                continue;
            }

            // Check for Labels
            if ($this->processLabels($this->currentLine)) {
                $this->currentRow++;
                continue;
            }

            // Data State: Handle Data until the next directive is encountered.
            if ($this->processData($this->currentLine)) {
                $this->currentRow++;
                continue;
            }

            $this->debugLog(fn() => "{$this->currentLine}\n");

            $this->processInstruction($this->currentLine);

            $this->currentRow++;
        }

        $this->debugLog(fn() => "Parsing complete.\n");
        $this->debugLog(fn() => "Total Valid Instructions Processed: " . count($this->results->instructions) . "\n");

        $this->printSource();
        $this->dumpResult();

        return $this->results;
    }

    /**
     * Print Source
     * 
     * Creates a consolidated Source Listing, with generated machine code, and saves
     * this to the output directory.
     */
    private function printSource(): void
    {
        if (!$this->srcListing) return;

        $this->debugLog(fn() => "Printing Consolidated Source File.\n");

        \ob_start();


        echo "--------------------------------\n";
        echo " Source Program Listing\n";
        echo " Date: " . date("F d, Y H:i:s") . "\n";
        echo "--------------------------------\n";

        foreach($this->lines as $index => $line) {
            echo sprintf("%06d", $index + 1) . ": " . $line . "\n";
        }

        echo "\n--------------------------------\n\n";

        $listing = \ob_get_clean();

        // Save this listing to the output directory.
        file_put_contents($this->config->workingDirectory . DIRECTORY_SEPARATOR . $this->config->outputFileName . ".src", $listing);

    }

    /**
     * Dump Results Object - While primarily a diagnostic aid, it can be used in production.
     */
    private function dumpResult(): void
    {
        if (!$this->showResults) return;

        $this->debugLog(fn() => "Printing Parsing Results.\n");

        echo $this->results;
        echo "\n";
    }

    /**
     * Process a file into an array of lines.
     * 
     * @return array<int,string>
     */
    private function getLines(string $contents): array
    {
        return explode("\n", $contents);
    }

    /**
     * Process a Label Definition
     */
    private function processLabels(string $line): bool
    {
        // Handle Global Labels
        if (str_ends_with($line, '::')) {
            $this->debugLog(fn() => "Global Label found: {$line}\n");

            $label = $this->labelHandler->parseLabel($line);

            if ($label) {
                $this->globalLabelHandler->handle(Directive::LABEL, [$label]);
            }

            return self::PROCESSED;
        }

        // Handle Local Labels
        if (str_ends_with($line, ':')) {
            $this->debugLog(fn() => "Local Label found: {$line}\n");

            $label = $this->labelHandler->parseLabel($line);

            if ($label) {
                $this->localLabelHandler->handle(Directive::LABEL, [$label]);
            }

            return self::PROCESSED;
        }

        return self::NOTPROCESSED;
    }

    /**
     * Process a Data Values for a Data Directive
     */
    private function processData(string $line): bool
    {
        if (! $this->dataState) {
            return self::NOTPROCESSED;
        }

        /** @var array<int,string> */
        $tokens = $this->tokenizeDirective($line);

        $this->debugLog(fn() => "Processing Data: " . implode("|", $tokens) . "\n");

        if (count($tokens) < 3) {
            $this->errorLog("Insufficient data operands for .data segments.\n");

            return self::PROCESSED;
        }

        $this->dataHandler->handle(Directive::DATA, $tokens);

        return self::PROCESSED;
    }

    /**
     * Tokenize String
     * 
     * Given a pattern, tokenize $candidate into an array of tokens.
     *
     * @return array<int,string>
     */
    private function tokenizeString(string $candidate, string $pattern): array
    {
        preg_match_all($pattern, $candidate, $matches, PREG_SET_ORDER);

        return array_map(function($match) {
            return isset($match[0]) && $match[0] !== '' ? $match[0] : $match[2];
        }, $matches);
    }

    /**
     * Tokenize Directive
     *
     * @return array<int,string>
     */
    private function tokenizeDirective(string $candidate): array
    {
        $pattern = '/(?|"([^"]*)"|(\[[^\]]*\]\??)|(\([^)]*\)\??))|([^,\s]+)/';

        return $this->tokenizeString($candidate, $pattern);
    }

    /**
     * Tokenize Instruction
     *
     * @return array<int,string>
     */
    private function tokenizeInstruction(string $candidate): array
    {
        $pattern = '/(?|"([^"]*)"|(\[[^\]]*\]\??)|(\([^)]*\)\??))|(,)|([^,\s]+)/';

        return $this->tokenizeString($candidate, $pattern);
    }

    /**
     * Process a Directive
     *
     * @return self::PROCESSED | self::NOTPROCESSED
     */
    private function processDirective(string $line): bool
    {
        if (!str_starts_with($line, '.')) {

            return self::NOTPROCESSED;
        }

        $tokens = $this->tokenizeDirective($line);

        if ($tokens === []) {
            $this->errorLog("Unable to parse an empty directive.\n");

            return self::NOTPROCESSED;
        }

        // Handle Directive
        $effect = $this->directiveDispatcher->dispatch($tokens);
        $this->applyDirectiveEffect($effect, $line);

        return self::PROCESSED;
    }

    /**
     * Skip Whitespaces & Inline, Single Line and Multiline Comments.
     */
    private function skipWhiteSpace(): bool
    {
        // Strip Whitespace
        $this->currentLine = trim($this->currentLine);

        // Skip Empty Lines
        if (empty($this->currentLine)) {

            return self::PROCESSED;
        }

        // Skip Comments
        if (str_starts_with($this->currentLine, '//')) {

            return self::PROCESSED;
        }

        if (str_starts_with($this->currentLine, ';')) {

            return self::PROCESSED;
        }

        // Filter Inline Comments
        if (str_contains($this->currentLine, '//')) {
            $this->currentLine = trim(explode('//', $this->currentLine)[0]);
        }

        // Skip Multiline Comments
        if (str_starts_with($this->currentLine, '/*')) {
            while (!str_contains($this->currentLine, '*/')) {
                $this->currentRow++;
                if ($this->currentRow > $this->lineCount) {
                    $this->debugLog(fn() => "Unclosed multiline comment.\n");

                    return self::PROCESSED;
                }
                $this->currentLine = $this->lines[$this->currentRow - 1];
            }

            return self::PROCESSED;
        }

        // Filter Spaces/Tabs before Commas, and replace all other Tabs with a single space.
        $this->currentLine = (string) preg_replace(['/\h+(?=,)/', '/\t+/'], ['', ' '], $this->currentLine);

        return self::NOTPROCESSED;
    }

    /**
     * Parse an Instruction
     */
    private function processInstruction(string $line): void
    {
        $this->debugLog(fn() => "Parsing instruction: {$line}\n");

        $tokens = $this->tokenizeInstruction($line);

        if ($tokens === []) {
            $this->errorLog("Unable to parse an empty instruction.\n");

            return;
        }

        $this->debugLog(fn(): string => "Extracted tokens: " . \implode("|", $tokens) . "\n");

        $this->instructionDispatcher->dispatch($tokens);
    }

    /**
     * Handle Include Directive
     *
     * @param array<string> $tokens
     */
    private function handleIncludeDirective(array $tokens): void
    {
        if (count($tokens) != 1) {
            $this->errorLog(".include directives require one operand.\n");

            return;
        }

        if (!file_exists($tokens[0])) {
            $this->errorLog("File not found.\n");

            return;
        }

        $filename = $tokens[0];

        $this->debugLog(fn() => "Include file ({$filename}) located.\n");

        $fileContents = file_get_contents($filename);

        if (!$fileContents) {
            $this->errorLog("Unable to retrieve file contents for .include directive.\n");

            return;
        }

        $this->currentScopeId++;
        $this->results->imports[$this->currentScopeId] = $filename;

        $lines = explode("\n", $fileContents);
        $lineCount = count($lines);

        // Add encapsulating directives & and adjust lineCount.
        \array_unshift($lines, '.include_begin ' . $this->currentScopeId);
        $lines[] = '.include_end';
        $lineCount += 2;

        $this->debugLog(fn() => "Merging included file of length {$lineCount} into program at line {$this->currentRow}.\n");

        \array_splice($this->lines, $this->currentRow, 0, $lines);

        $this->debugLog(fn() => "Imported file ({$filename}) into program at line {$this->currentRow}.\n");

        $this->lineCount += $lineCount;
    }

    /**
     * Determine Local Id
     *
     * When an importation of an include file is active by a .import directive,
     * and the scopeStack list has more than one entry, the localId should be
     * of the file that included the current file.  Otherwise it is set to the 
     * current file.
     * 
     * If an importation is not active, this returns the current file inclusion 
     * Id, if available, or 1, which is the main file Id.
     */
    private function determineLocalId(): int
    {
        if ($this->importActive) {

            return $this->parentScopeId() ?? $this->currentScopeId();
        }

        return $this->currentScopeId();
    }

    /**
     * Current Scope Id
     * 
     * Returns the value of the current active scope Id of the file being processed.
     */
    private function currentScopeId(): int
    {
        return $this->scopeStack[0] ?? 1;
    }

    /**
     * Parent Scope Id
     * 
     * Returns the value of the scope Id of the parent of the file being processed.
     */
    private function parentScopeId(): ?int
    {
        return $this->scopeStack[1] ?? null;
    }

    /**
     * Begin Include
     * 
     * This injects the include Id onto the include stack (nest),
     * and returns the Id of the current include file.
     */
    private function beginInclude(): int
    {
        \array_unshift($this->scopeStack, $this->currentScopeId);

        return $this->currentScopeId;
    }

    /**
     * End Include
     * 
     * This terminates the current file inclusion.
     */
    private function endInclude(): void
    {
        if ($this->scopeStack !== []) {
            \array_shift($this->scopeStack);
        }
    }

    /**
     * Set Data State
     * 
     * This flag determines if the parser should expect data to be processed or instructions.
     */
    private function setDataState(bool $active): void
    {
        $this->dataState = $active;
    }

    /**
     * Apply Directive Effect
     * 
     * This processes the return effect object from the Directive Handlers.
     */
    private function applyDirectiveEffect(DirectiveEffect $effect, string $line = ''): void
    {
        $this->setDataState(false);

        if ($effect->dataState !== null) {
            $this->setDataState($effect->dataState);
        }

        if ($effect->importState !== null) {
            $this->setImportState($effect->importState);
        }

        if ($effect->includeInProcess !== null) {
            if ($effect->includeInProcess) {
                $currentScopeId = $this->beginInclude();
                $this->labelHandler->setContext($this->currentLocalId());

                $this->debugLog(fn(): string => "Handling Include Begin Directive (scope: {$currentScopeId})\n");

                $this->addInstruction(InstructionFactory::directive(
                    Directive::INCLUDE_BEGIN,
                    [new Operand(OperandType::Number, $currentScopeId, AddressMode::Immediate)],
                    0,
                    $this->currentRow()
                ));

            } else {
                $this->endInclude();
            }
            $this->setImportState(false);
        }

        if ($effect->tokens !== null) {
            $this->handleIncludeDirective($effect->tokens);
        }

        if (! empty($line)) {
            $this->results->directives[] = $line;
        }
    }

    /**
     * Set Import State
     * When active, include file definitions will be considered external, if a current
     * label already exists in another scope.
     */
    private function setImportState(bool $active): void
    {
        $this->importActive = $active;
    }

    /**
     * Directive Processor Context API Implementation
     * 
     * These functions are wrappers for API handling
     * of Directives.
     */

    /**
     * Add Instruction
     * 
     * Adds an Instruction to the list of all general instructions and directives.
     */
    public function addInstruction(Instruction $instruction): void
    {
        $this->results->instructions[] = $instruction;
    }

    /**
     * Add Data
     * 
     * Adds a Data Instruction to the list of relocatable data segments. 
     */
    public function addData(Instruction $data): void
    {
        $this->results->data[] = $data;
    }

    /**
     * Current Row
     * 
     * Returns the current row of the file being processed.
     *
     * @return integer
     */
    public function currentRow(): int
    {
        return $this->currentRow;
    }

    /**
     * Current Local Id
     * 
     * Returns the value of the Local Id of the file being processed.
     * 
     * @return integer
     */
    public function currentLocalId(): int
    {
        return $this->determineLocalId();
    }

    /**
     * Is Handling Includes
     * 
     * Returns true if an included file is presently being processed.
     *
     * @return boolean
     */
    public function isHandlingIncludes(): bool
    {
        return count($this->scopeStack) > 1;
    }

    /**
     * Is Import Active
     * 
     * Returns true if an included file is presently being processed 
     * as an import. When importing is active, .define directives are 
     * handled as .extern directives if they've been previously defined.
     *
     * @return boolean
     */
    public function isImportActive(): bool
    {
        return $this->importActive;
    }

    /**
     * Debug
     * 
     * Provides a means to log debugging information through a 
     * provider closure.
     *
     * @param Closure $provider
     * @return void
     */
    public function debug(Closure $provider): void
    {
        $this->debugLog($provider);
    }

    /**
     * Error
     * 
     * Provides a means to log an error.
     *
     * @param string $message
     * @return void
     */
    public function error(string $message): void
    {
        $this->errorLog($message);
    }

    /**
     * Warning
     * 
     * Provides a means to log a warning.
     *
     * @param string $message
     * @return void
     */
    public function warning(string $message): void
    {
        $this->warningLog($message);
    }
}