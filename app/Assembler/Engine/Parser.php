<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Contracts\DirectiveContext;
use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Handlers\DataHandler;
use App\Assembler\Handlers\Directives\DirectiveDispatcher;
use App\Assembler\Handlers\GlobalLabelHandler;
use App\Assembler\Handlers\Instructions\InstructionDispatcher;
use App\Assembler\Handlers\LocalLabelHandler;
use App\Assembler\Handlers\Parsers\OperandParser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Services\LabelService;
use Closure;

use function array_shift;
use function array_splice;
use function array_unshift;
use function ob_get_clean;
use function ob_start;

/**
 * Parser Class
 *
 * This class is responsible for parsing the candidate file into Directive, Instructions
 * (with their respective operands), Data, and Labels with their references.  It
 * orchestrates the parsing process with explicit handlers.
 *
 * @copyright 2026 All Rights Reserved.
 */
final class Parser implements DirectiveContext, ParserCommands
{
    public const bool PROCESSED = true;

    public const bool NOTPROCESSED = false;

    private string $currentLine;

    private int $currentRow;

    private bool $dataState;

    private readonly bool $debugFlag;

    private bool $importActive;

    private int $lastScopeId;

    private int $lineCount;

    /** @var string[] */
    private array $lines;

    private readonly bool $showResults;

    /** @var array<int,int> */
    private array $scopeStack;

    private readonly bool $srcListing;

    private readonly DataHandler $dataHandler;

    private readonly DirectiveDispatcher $directiveDispatcher;

    private readonly InstructionDispatcher $instructionDispatcher;

    private readonly GlobalLabelHandler $globalLabelHandler;

    private readonly LabelService $labelService;

    private readonly LocalLabelHandler $localLabelHandler;

    private readonly OperandParser $operandParser;

    public function __construct(private readonly AssemblerResults $results, private readonly Config $config)
    {
        $this->results->state = 'Parsing';

        $this->currentRow = 1;
        $this->lines = [];
        $this->lineCount = 0;

        $this->debugFlag = $this->config->debug;
        $this->showResults = $this->config->showResults;
        $this->srcListing = $this->config->srcListing;

        $this->lastScopeId = 1;
        $this->scopeStack = [1];    // Add the scope of the main assembly file.
        $this->importActive = false;
        $this->dataState = false;

        $this->labelService = new LabelService($this->results->labels);
        $this->labelService->setContext($this->determineLocalId());

        $this->operandParser = new OperandParser($this->labelService);

        $directiveServices = new DirectiveServices(
            $this->labelService,
            $this->operandParser,
            $this
        );

        $this->directiveDispatcher = new DirectiveDispatcher($directiveServices);

        $this->dataHandler = new DataHandler($directiveServices);

        $this->globalLabelHandler = new GlobalLabelHandler($directiveServices);

        $this->localLabelHandler = new LocalLabelHandler($directiveServices);

        $this->instructionDispatcher = new InstructionDispatcher(new InstructionServices(
            $this->labelService,
            $this->operandParser,
            $this
        ));
    }

    /**
     * Primary Parsing Method - Controlling Parsing Flow
     */
    public function parse(string $fileContents): AssemblerResults
    {
        $this->lines = $this->getLines($fileContents);
        $this->lineCount = count($this->lines);
        $this->results->fileLineMap[1] = ['id' => 1, 'count' => $this->lineCount, 'extra' => 0, 'index' => 1];

        $this->debugLog(fn (): string => "File contains {$this->lineCount} lines.\n");
        $this->debugLog(fn (): string => "Begin parsing file contents, line-by-line.\n");

        while ($this->currentRow <= $this->lineCount) {

            $this->currentLine = $this->lines[$this->currentRow - 1];

            if ($this->skipWhiteSpace()) {
                $this->currentRow++;

                continue;
            }

            if ($this->processDirective($this->currentLine)) {
                $this->currentRow++;

                continue;
            }

            if ($this->processLabels($this->currentLine)) {
                $this->currentRow++;

                continue;
            }

            if ($this->processData($this->currentLine)) {
                $this->currentRow++;

                continue;
            }

            $this->debugLog(fn (): string => $this->currentLine."\n");

            $this->processInstruction($this->currentLine);

            $this->currentRow++;
        }

        $this->debugLog(fn (): string => "Parsing complete.\n");
        $this->debugLog(fn (): string => 'Total Valid Instructions Processed: '.count($this->results->instructions)."\n");

        $this->printSource();
        $this->dumpResult();

        return $this->results;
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
     */
    public function currentRow(): int
    {
        return $this->currentRow;
    }

    /**
     * Current Local Id
     *
     * Returns the value of the Local Id of the file being processed.
     */
    public function currentLocalId(): int
    {
        return $this->determineLocalId();
    }

    /**
     * Is Handling Includes
     *
     * Returns true if an included file is presently being processed.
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
     */
    public function debug(Closure $provider): void
    {
        $this->debugLog($provider);
    }

    /**
     * Error
     *
     * Provides a means to log an error.
     */
    public function error(string $message): void
    {
        $this->errorLog($message);
    }

    /**
     * Warning
     *
     * Provides a means to log a warning.
     */
    public function warning(string $message): void
    {
        $this->warningLog($message);
    }

    /**
     * End of Context API
     */

    /**
     * Debug Log
     *
     * @param  Closure(): string  $provider
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->debugFlag) {
            $message = $provider();
            echo 'DEBUG: Parser: Line: '.$this->currentRow.': '.$message;
        }
    }

    /**
     * Error Log
     */
    private function errorLog(string $message): void
    {
        $this->results->errors++;
        echo 'ERROR: Line: '.$this->currentRow.': '.$message;
    }

    /**
     * Warning Log
     */
    private function warningLog(string $message): void
    {
        echo 'WARNING: Line: '.$this->currentRow.': '.$message;
    }

    /**
     * Print Source
     *
     * Creates a consolidated Source Listing, with generated machine code, and saves
     * this to the output directory.
     */
    private function printSource(): void
    {
        if (! $this->srcListing) {
            return;
        }

        $this->debugLog(fn (): string => "Printing Consolidated Source File.\n");

        ob_start();

        echo "--------------------------------\n";
        echo " Source Program Listing\n";
        echo ' Date: '.date('F d, Y H:i:s')."\n";
        echo "--------------------------------\n";

        foreach ($this->lines as $index => $line) {
            echo sprintf('%06d', $index + 1).': '.$line."\n";
        }

        echo "\n--------------------------------\n\n";

        $listing = ob_get_clean();

        // Save this listing to the output directory.
        file_put_contents($this->config->workingDirectory.DIRECTORY_SEPARATOR.$this->config->outputFileName.'.src', $listing);

    }

    /**
     * Dump Results Object - While primarily a diagnostic aid, it can be used in production.
     */
    private function dumpResult(): void
    {
        if (! $this->showResults) {
            return;
        }

        $this->debugLog(fn (): string => "Printing Parsing Results.\n");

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
        $this->debugLog(fn (): string => "Exploding file contents.\n");

        return explode("\n", $contents);
    }

    /**
     * Skip Whitespaces & Inline, Single Line and Multiline Comments.
     *
     * @return self::PROCESSED | self::NOTPROCESSED
     */
    private function skipWhiteSpace(): bool
    {
        // Strip Whitespace
        $this->currentLine = mb_trim($this->currentLine);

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
            $this->currentLine = mb_trim(explode('//', $this->currentLine)[0]);
        }

        // Skip Multiline Comments
        if (str_starts_with($this->currentLine, '/*')) {
            while (! str_contains($this->currentLine, '*/')) {
                if ($this->currentRow + 1 > $this->lineCount) {
                    $this->debugLog(fn (): string => "Unclosed multiline comment. End of file reached.\n");

                    return self::PROCESSED;
                }

                $this->currentRow++;
                $this->currentLine = $this->lines[$this->currentRow - 1];
            }

            return self::PROCESSED;
        }

        // Filter Spaces/Tabs before Commas, and replace all other Tabs with a single space.
        $this->currentLine = (string) preg_replace(['/\h+(?=,)/', '/\t+/'], ['', ' '], $this->currentLine);

        return self::NOTPROCESSED;
    }

    /**
     * Process a Directive
     *
     * @return self::PROCESSED | self::NOTPROCESSED
     */
    private function processDirective(string $line): bool
    {
        if (! str_starts_with($line, '.')) {

            return self::NOTPROCESSED;
        }

        $tokens = $this->tokenizeDirective($line);

        if ($tokens === []) {
            $this->errorLog("Unable to parse an empty directive.\n");

            return self::NOTPROCESSED;
        }

        $this->applyDirectiveEffect($this->directiveDispatcher->dispatch($tokens), $line);

        return self::PROCESSED;
    }

    /**
     * Parse an Instruction
     */
    private function processInstruction(string $line): void
    {
        $this->debugLog(fn (): string => "Parsing instruction: {$line}\n");

        $tokens = $this->tokenizeInstruction($line);

        if ($tokens === []) {
            $this->errorLog("Unable to parse an empty instruction.\n");

            return;
        }

        $this->debugLog(fn (): string => 'Extracted tokens: '.\implode('|', $tokens)."\n");

        $this->instructionDispatcher->dispatch($tokens);
    }

    /**
     * Process a Label Definition
     *
     * @return self::PROCESSED | self::NOTPROCESSED
     */
    private function processLabels(string $line): bool
    {
        // Handle Global Labels
        if (str_ends_with($line, '::')) {
            $this->debugLog(fn (): string => "Global Label found: {$line}\n");

            $label = $this->labelService->parseLabel($line);

            if ($label) {
                $this->globalLabelHandler->handle(Directive::LABEL, [$label]);
            }

            return self::PROCESSED;
        }

        // Handle Local Labels
        if (str_ends_with($line, ':')) {
            $this->debugLog(fn (): string => "Local Label found: {$line}\n");

            $label = $this->labelService->parseLabel($line);

            if ($label) {
                $this->localLabelHandler->handle(Directive::LABEL, [$label]);
            }

            return self::PROCESSED;
        }

        return self::NOTPROCESSED;
    }

    /**
     * Process Data Values for a Data Directive
     *
     * @return self::PROCESSED | self::NOTPROCESSED
     */
    private function processData(string $line): bool
    {
        if (! $this->dataState) {
            return self::NOTPROCESSED;
        }

        /** @var array<int,string> */
        $tokens = $this->tokenizeDirective($line);

        $this->debugLog(fn () => 'Processing Data: '.implode('|', $tokens)."\n");

        if (count($tokens) < 3) {
            $this->errorLog("Insufficient data operands for .data segments.\n");

            return self::PROCESSED;
        }

        $this->dataHandler->handle(Directive::DATA, $tokens);

        return self::PROCESSED;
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
     * Tokenize String
     *
     * Given a pattern, tokenize $candidate into an array of tokens.
     *
     * @return array<int,string>
     */
    private function tokenizeString(string $candidate, string $pattern): array
    {
        preg_match_all($pattern, $candidate, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match) => isset($match[0]) && $match[0] !== '' ? $match[0] : $match[2], $matches);
    }

    /**
     * Handle Include Directive
     *
     * This function processes an include directive.
     *
     * This directive handler is managed within the parser since it mutates the source
     * state directly.
     *
     * @param  array<string>  $tokens
     */
    private function handleIncludeDirective(array $tokens): void
    {
        if ($this->importActive) {
            $this->warningLog(".include directives are not supported within a file where a .import directive is active.\n");

            return;
        }

        if (count($tokens) !== 1) {
            $this->errorLog(".include directives require one operand.\n");

            return;
        }

        $filename = $this->config->workingDirectory.'/'.$tokens[0];

        if (! file_exists($filename)) {
            $this->errorLog(".include file not found ({$filename}).\n");

            return;
        }

        $this->debugLog(fn (): string => "Include file ({$filename}) located.\n");

        $fileContents = file_get_contents($filename);

        if (! $fileContents) {
            $this->errorLog("Unable to retrieve file contents for .include directive.\n");

            return;
        }

        $this->lastScopeId++;
        $this->results->imports[$this->lastScopeId] = $filename;
        $this->debugLog(fn (): string => "Added new scope context ({$this->lastScopeId}) for file {$filename}.\n");

        $lines = explode("\n", $fileContents);
        $lineCount = count($lines);

        $this->results->fileLineMap[$this->lastScopeId] = ['id' => $this->lastScopeId, 'count' => $lineCount, 'extra' => 2, 'index' => $this->currentRow + 1];

        // Add encapsulating directives & and adjust lineCount.
        array_unshift($lines, '.include_begin '.$this->lastScopeId);
        $lines[] = '.include_end';
        $lineCount += 2;

        $this->debugLog(fn (): string => "Merging included file of length {$lineCount} into program at line {$this->currentRow}.\n");

        array_splice($this->lines, $this->currentRow, 0, $lines);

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
     * Add Scope Id
     *
     * Inserts a new Scope ID onto the top of the scopeStack.
     */
    private function addScopeId(int $newScope): void
    {
        array_unshift($this->scopeStack, $newScope);
    }

    /**
     * Pop Scope Id
     *
     * This function removes the top element, if present, off of the
     * scopeStack.
     */
    private function popScopeId(): void
    {
        if ($this->scopeStack !== []) {
            array_shift($this->scopeStack);
        }
    }

    /**
     * Set Import State
     *
     * When active, include file definitions will be considered external, if a current
     * label already exists in another scope.
     */
    private function setImportState(bool $active): void
    {
        $this->importActive = $active;
    }

    /**
     * Begin Include
     *
     * This injects the include Id onto the include stack (nest),
     * and returns the Id of the current include file.
     */
    private function beginInclude(): void
    {
        $this->addScopeId($this->lastScopeId);

        $this->labelService->setContext($this->currentLocalId());

        $this->debugLog(fn (): string => "Handling Include Begin Directive (scope: {$this->lastScopeId})\n");

        $this->addInstruction(InstructionFactory::directive(
            Directive::INCLUDE_BEGIN,
            [new Operand(OperandType::Number, $this->lastScopeId, AddressMode::Immediate)],
            0,
            $this->currentRow()
        ));
    }

    /**
     * End Include
     *
     * This terminates the current file inclusion.
     */
    private function endInclude(): void
    {
        $this->popScopeId();

        $this->labelService->setContext($this->currentLocalId());

        $this->debugLog(fn (): string => "Handled Include End Directive (scope: {$this->currentLocalId()})\n");
    }

    /**
     * Set Data State
     *
     * This flag determines if the parser should expect data to be the next processed or
     * further instructions.
     */
    private function setDataState(bool $active): void
    {
        $this->dataState = $active;
    }

    /**
     * Apply Directive Effect
     *
     * This processes the return effect object from the Directive Handlers, mutating
     * state as required.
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
                $this->beginInclude();
            } else {
                $this->endInclude();
            }
        }

        if ($effect->tokens !== null) {
            $this->handleIncludeDirective($effect->tokens);
        }

        if (! empty($line)) {
            $this->results->directives[] = $line;
        }
    }
}
