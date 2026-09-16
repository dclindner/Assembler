<?php

namespace App\Assembler\Engine;

use App\Assembler\Contracts\DirectiveContext;
use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Handlers\DataHandler;
use App\Assembler\Handlers\DirectiveDispatcher;
use App\Assembler\Handlers\GlobalLabelHandler;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\LocalLabelHandler;
use App\Assembler\Handlers\OperandParser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\CommaLocale;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;
use App\Assembler\Types\RegisterGroupType;
use Closure;

/**
 * Parser Class
 * This class is responsible for parsing the candidate file into Directive, Instructions (with their respective operands), and Labels
 * with their references.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Parser implements ParserCommands, DirectiveContext
{
    const bool PROCESSED = true;
    const bool NOTPROCESSED = false;

    public ParseResults $results;

    private bool $debug;

    private int $currentRow;

    private string $currentLine;

    /** @var string[] */
    private array $lines;

    private int $lineCount;

    private bool $printResults;

    private bool $srcListing;

    private bool $dataState;

    private bool $importActive;

    private int $currentScopeId;

    /** @var array<int,int> */
    private array $scopeStack;

    private LabelHandler $labelHandler;

    private GlobalLabelHandler $globalLabelHandler;

    private LocalLabelHandler $localLabelHandler;

    private DataHandler $dataHandler;
    
    private OperandParser $operandParser;

    private DirectiveDispatcher $directiveDispatcher;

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
        $this->scopeStack = [1];
        $this->currentScopeId = 1;
        $this->importActive = false;
        $this->dataState = false;
        $this->printResults = $this->config->printResults;
        $this->srcListing = $this->config->srcListing;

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

        $this->localLabelHandler = new localLabelHandler(new DirectiveServices(
            $this->labelHandler,
            $this->operandParser,
            $this
        ));
    }

    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     * @return void
     */
    public function debugLog(Closure $provider): void
    {
        if ($this->debug) {
            $message = $provider();
            echo 'DEBUG: Parser: Line: ' . $this->currentRow . ': ' . $message;
        }
    }

    /**
     * Error Log
     *
     * @param string $message
     * @return void
     */
    public function errorLog(string $message): void
    {
        $this->results->errors++;
        echo 'ERROR: Line: ' . $this->currentRow . ': ' . $message;
    }

    public function warningLog(string $message): void
    {
        echo 'WARNING: Line: ' . $this->currentRow . ': ' . $message;
    }

    /**
     * Primary Parsing Method - Controlling Parsing Flow
     *
     * @param string $fileContents
     * @return ParseResults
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

            // Data State: Handle Data until the next directive.
            if ($this->dataState) {
                if ($this->processData($this->currentLine)) {
                    $this->currentRow++;
                    continue;
                }
            }

            $this->debugLog(fn() => "{$this->currentLine}\n");

            $this->parseInstruction($this->currentLine);
            $this->currentRow++;
        }

        $this->debugLog(fn() => "Parsing complete.\n");
        $this->debugLog(fn() => "Total Valid Instructions Processed: " . count($this->results->instructions) . "\n");

        $this->printSource();
        $this->printResult();

        return $this->results;
    }

    /**
     * Print Source
     * 
     * Creates a combined Source Listing, with generated machine code, and saves
     * this to the output directory.
     *
     * @return void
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
     * Print Results Object
     *
     * @return void
     */
    private function printResult(): void
    {
        if (!$this->printResults) return;

        $this->debugLog(fn() => "Printing Parsing Results.\n");

        echo $this->results;
        echo "\n";
    }

    /**
     * Process a file into an array of lines.
     *
     * @param string $contents
     * @return array<int,string>
     */
    private function getLines(string $contents): array
    {
        return explode("\n", $contents);
    }

    /**
     * Process a Label Definition
     *
     * @param string $line
     * @return boolean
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
     *
     * @param string $line
     * @return boolean
     */
    private function processData(string $line): bool
    {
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
     * Given a pattern, tokenize $candidate into an array of tokens.
     *
     * @param string $candidate
     * @param string $pattern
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
     * @param string $candidate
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
     * @param string $candidate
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
     * @param string $line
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
        $this->applyDirectiveEffect($effect);

        return self::PROCESSED;
    }

    /**
     * Skip Whitespaces & Inline, Single Line and Multiline Comments.
     *
     * @return boolean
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
     *
     * @param string $line
     * @return void
     */
    private function parseInstruction(string $line): void
    {
        $this->debugLog(fn() => "Parsing instruction: {$line}\n");

        $tokens = $this->tokenizeInstruction($line);

        if ($tokens === []) {
            $this->errorLog("Unable to parse an empty instruction.\n");
            return;
        }

        $this->debugLog(fn(): string => "Extracted tokens: " . \implode("|", $tokens) . "\n");

        $opcode = OpCode::fromMnemonic($tokens[0]);

        if (! $opcode) {
            $this->errorLog("Unknown instruction found: {$tokens[0]}\n");
            return;
        }

        // Execute the OpCode Handler
        if (! $opcode->handler) {
            $this->errorLog("Handler method not defined for instruction {$opcode->mnemonic}\n");
            return;
        }

        $handlerMethod = $opcode->handler;

        if (! method_exists($this, $handlerMethod)) {
            $this->errorLog("Handler method {$handlerMethod} not implemented for instruction {$opcode->mnemonic}\n");
            return;
        }

        $this->$handlerMethod($opcode, $tokens);
    }

    /**
     * Handle JMP (and related) Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleJmp(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 2) {
            $this->errorLog("JMP instructions requires exactly one operand.\n");
            return;
        }

        $operand = $this->operandParser->parseImmediate($tokens[1]);

        // TODO: Handle Expressions

        if ($operand->type !== OperandType::Number && $operand->type !== OperandType::Label) {
            if ($operand->type !== OperandType::Text) {
                $this->errorLog("JMP instructions require an immediate value or resolvable label as the operand.\n");
                return;
            }
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$operand], OpCode::OPCODE_SIZE_TWO, $this->currentRow);
    }

    /**
     * Handle Generic Load Instructions
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     * @return void
     */
    private function handleGenericLoad(OpCode $opcode, array $tokens)
    {
        // Token layout is expected to be:
        // [ mnemonic, destination, ',', source ]
        // Example: LOAD R0, #5
        // Example: LOAD R0, [R1]

        if (count($tokens) < 4) {
            $this->errorLog("Instruction '{$opcode->mnemonic}' requires a destination and source operand.\n");
            return;
        }

        $destToken = $tokens[1] ?? null;
        $comma     = $tokens[2] ?? null;
        $srcToken  = $tokens[3] ?? null;

        if ($destToken === null || $comma !== ',' || $srcToken === null) {
            $this->errorLog("Instruction '{$opcode->mnemonic}' must use the form: dest, source.\n");
            return;
        }

        $registerGroup = RegisterGroupType::BYTEWORD;

        $destination = $this->operandParser->parseDestination(
            $destToken,
            $opcode->dmode ?? [],
            $registerGroup
        );

        $source = $this->operandParser->parseSource(
            $srcToken,
            $opcode->smode ?? [],
            $registerGroup
        );

        if ($destination->type === OperandType::Unknown) {
            $this->errorLog("Invalid destination operand for '{$opcode->mnemonic}': {$destToken}\n");
            return;
        }

        if ($source->type === OperandType::Unknown) {
            $this->errorLog("Invalid source operand for '{$opcode->mnemonic}': {$srcToken}\n");
            return;
        }

        if (!in_array($destination->mode, $opcode->dmode ?? [], true)) {
            $this->errorLog("Destination addressing mode is not valid for '{$opcode->mnemonic}'.\n");
            return;
        }

        if (!in_array($source->mode, $opcode->smode ?? [], true)) {
            $this->errorLog("Source addressing mode is not valid for '{$opcode->mnemonic}'.\n");
            return;
        }
        
        $instructionSize = in_array(
            $source->mode,
            [AddressMode::Register, AddressMode::RegisterIndirect],
            true
        )
            ? OpCode::OPCODE_SIZE_ONE
            : OpCode::OPCODE_SIZE_TWO;

        $this->results->instructions[] = new Instruction(
            $opcode,
            InstructionType::INSTRUCTION,
            [$destination, $source],
            $instructionSize,
            $this->currentRow
        );
    }

    /**
     * Handle Load Index Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleLoadIndexed(OpCode $opcode, array $tokens): void
    {
        $this->handleIndexedInstruction($opcode, $tokens, CommaLocale::REGISTER,
        RegisterGroupType::BYTEWORD);
    }

    /**
     * Check Required Operands
     * Validates that the number of tokens is sufficient to support the required Operands.
     * This function returns true if further processing is allowed/required.
     *
     * @param OpCode $opcode
     * @param integer $numOfTokens
     * @param array<string> $tokens
     * @return boolean
     */
    private function checkRequiredOperands(OpCode $opcode, int $numOfTokens, array $tokens): bool
    {
        $ocName = \strtoupper($opcode->mnemonic);

        if (\array_key_exists(2, $tokens) && $tokens[2] === ',') {
            $numOfTokens -= 1;
        }

        if (is_array($opcode->requiredOperands) && !in_array($numOfTokens, $opcode->requiredOperands)) {
            $string = "[" . implode(", ", $opcode->requiredOperands) . "]";
            $this->errorLog("{$ocName} instructions require {$string} operands. Operands found: {$numOfTokens}\n");
            return false;
        }

        if (\is_int($opcode->requiredOperands) && ($numOfTokens !== $opcode->requiredOperands)) {
            $this->errorLog("{$ocName} instructions require exactly {$opcode->requiredOperands} operands. Operands found: {$numOfTokens}\n");
            return false;
        }

        if ($opcode->requiredOperands === 0) {
            $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [], OpCode::OPCODE_SIZE_ONE, $this->currentRow);
            return false;
        }

        return true;
    }

    /**
     * Handle Store Index Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleStoreIndexed(OpCode $opcode, array $tokens): void
    {
        $this->handleIndexedInstruction($opcode, $tokens, CommaLocale::INDEXED,
        RegisterGroupType::BYTEWORD);
    }

    /**
     * Handle Indexed Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @param CommaLocale $commaLocation
     * @param RegisterGroupType $registerGroup
     * @return void
     */
    private function handleIndexedInstruction(OpCode $opcode, array $tokens, CommaLocale $commaLocation,
        RegisterGroupType $registerGroup = RegisterGroupType::WORD): void
    {
        $ocName = strtoupper($opcode->mnemonic);

        if (count($tokens) !== 4 || ($tokens[2] ?? null) !== ',') {
            $this->errorLog(
                "{$ocName} requires two operands separated by a comma.\n"
            );
            return;
        }

        if ($commaLocation === CommaLocale::REGISTER) {
            // LOADI register, [word-register + index-register]
            $register = $this->operandParser->parseRegister(
                $tokens[1],
                $registerGroup
            );

            $indexed = $this->operandParser->parseIndexedRegister(
                $tokens[3],
                RegisterGroupType::WORD
            );

            if ($register->type !== OperandType::Register) {
                $this->errorLog(
                    "{$ocName} requires the form: register, [base + index].\n"
                );
                return;
            }

            if (!is_array($indexed) || count($indexed) !== 2) {
                $this->errorLog(
                    "{$ocName} requires the form: register, [base + index].\n"
                );
                return;
            }

            $operands = [$register, ...$indexed];
        } else {
            // STOREI [word-register + index-register], register
            $indexed = $this->operandParser->parseIndexedRegister(
                $tokens[1],
                RegisterGroupType::WORD
            );

            $register = $this->operandParser->parseRegister(
                $tokens[3],
                $registerGroup
            );

            if (!is_array($indexed) || count($indexed) !== 2) {
                $this->errorLog(
                    "{$ocName} requires the form: [base + index], register.\n"
                );
                return;
            }

            if ($register->type !== OperandType::Register) {
                $this->errorLog(
                    "{$ocName} requires the form: [base + index], register.\n"
                );
                return;
            }

            $operands = [...$indexed, $register];
        }

        $this->results->instructions[] = new Instruction(
            $opcode,
            InstructionType::INSTRUCTION,
            $operands,
            OpCode::OPCODE_SIZE_ONE,
            $this->currentRow
        );
    }

    /**
     * Handle Store Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleStore(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) < 4) {
            $this->errorLog("STORE requires a destination and a source operand.\n");
            return;
        }

        if ($tokens[2] !== ',') {
            $this->errorLog("STORE requires the form: destination, source.\n");
            return;
        }

        $destToken = $tokens[1];
        $srcToken  = $tokens[3];

        $destOperand = $this->operandParser->parseDestination($destToken, $opcode->dmode ?? [], RegisterGroupType::WORD);
        $srcOperand  = $this->operandParser->parseSource($srcToken, $opcode->smode ?? [], RegisterGroupType::BYTEWORD);

        if ($destOperand->type === OperandType::Unknown) {
            $this->errorLog("STORE destination operand is invalid: {$destToken}\n");
            return;
        }

        if ($srcOperand->type === OperandType::Unknown) {
            $this->errorLog("STORE source operand is invalid: {$srcToken}\n");
            return;
        }

        if (!in_array($destOperand->mode, $opcode->dmode, true)) {
            $this->errorLog("STORE destination must be a memory reference or register indirect operand.\n");
            return;
        }

        if (!in_array($srcOperand->mode, $opcode->smode, true)) {
            $this->errorLog("STORE source must be a register.\n");
            return;
        }

        $instructionSize = in_array($destOperand->mode, [AddressMode::RegisterIndirect], true)
            ? OpCode::OPCODE_SIZE_ONE
            : OpCode::OPCODE_SIZE_TWO;

        $this->results->instructions[] = new Instruction(
            $opcode,
            InstructionType::INSTRUCTION,
            [$destOperand, $srcOperand],
            $instructionSize,
            $this->currentRow
        );
    }

    /**
     * Handle Generic Instruction
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleGenericInstruction(OpCode $opcode, array $tokens, RegisterGroupType $registerGroup = RegisterGroupType::WORD): void
    {
        $currentToken = 1;
        $operands = [];
        $numOfTokens = count($tokens) - 1;

        if (!$this->checkRequiredOperands($opcode, $numOfTokens, $tokens)) {
            return;
        }

        $hasDestination = !in_array(
            AddressMode::NotApplicable,
            $opcode->dmode,
            true
        );

        $hasSource = !in_array(
            AddressMode::NotApplicable,
            $opcode->smode,
            true
        );

        $optionalImmediateSource = in_array(
            AddressMode::NotApplicable,
            $opcode->smode,
            true
        ) && in_array(
            AddressMode::Immediate,
            $opcode->smode,
            true
        );

        /*
        * A destination is always the first operand.
        */
        if ($hasDestination) {
            if (!array_key_exists($currentToken, $tokens)) {
                $this->errorLog("{$opcode->mnemonic} instruction is missing its destination operand.\n");
                return;
            }

            $destinationToken = $tokens[$currentToken];

            if ($numOfTokens > 1) {
                if (($tokens[$currentToken + 1] ?? null) !== ',') {
                    $this->errorLog("A comma must follow the destination operand '{$destinationToken}'.\n");
                    return;
                }

                $currentToken += 2;
            }

            $destination = $this->operandParser->parseDestination(
                $destinationToken,
                $opcode->dmode,
                $registerGroup
            );

            if (
                $destination->type !== OperandType::Register ||
                !in_array($destination->mode, $opcode->dmode, true)
            ) {
                $this->errorLog(
                    "{$opcode->mnemonic} instruction destination operand must be a valid register.\n"
                );
                return;
            }

            $operands[] = $destination;
        }

        /*
        * A normal source operand is required when smode does not contain
        * NotApplicable.
        */
        if ($hasSource) {
            if (!array_key_exists($currentToken, $tokens)) {
                $this->errorLog("{$opcode->mnemonic} instruction is missing its source operand.\n");
                return;
            }

            $source = $this->operandParser->parseSource($tokens[$currentToken], $opcode->smode,$registerGroup);

            if ($source->type === OperandType::Unknown || !in_array($source->mode, $opcode->smode, true)) {
                $this->errorLog(
                    "{$opcode->mnemonic} instruction source operand has an invalid addressing mode.\n"
                );
                return;
            }

            $operands[] = $source;

            $size = $source->type === OperandType::Register
                ? OpCode::OPCODE_SIZE_ONE
                : OpCode::OPCODE_SIZE_TWO;

            $this->results->instructions[] = new Instruction(
                $opcode,
                InstructionType::INSTRUCTION,
                $operands,
                $size,
                $this->currentRow
            );

            return;
        }

        /*
        * Special case for instructions such as increment, decrement, and
        * shifts:
        *
        *   smode = [NotApplicable, Immediate]
        *
        * The immediate operand is optional and, when present, must be
        * between 0 and 15.
        */
        
        $optionalSourcePresent = $hasDestination
            ? $numOfTokens > 1
            : $numOfTokens > 0;

        if ($optionalImmediateSource && $optionalSourcePresent) {
            $source = $this->operandParser->parseSource(
                $tokens[$currentToken],
                [AddressMode::Immediate],
                $registerGroup
            );

            if (
                $source->type === OperandType::Unknown ||
                $source->mode !== AddressMode::Immediate
            ) {
                $this->errorLog(
                    "{$opcode->mnemonic} instruction source operand must be an immediate value.\n"
                );
                return;
            }

            if (
                !is_int($source->value) ||
                $source->value < 0 ||
                $source->value > 15
            ) {
                $this->errorLog(
                    "{$opcode->mnemonic} instruction source operand must be a value between 0 and 15.\n"
                );
                return;
            }

            $operands[] = $source;
        }

        $this->results->instructions[] = new Instruction(
            $opcode,
            InstructionType::INSTRUCTION,
            $operands,
            OpCode::OPCODE_SIZE_ONE,
            $this->currentRow
        );
    }

    /**
     * Handle Generic Word Instruction
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleGenericWordInstruction(OpCode $opcode, array $tokens): void
    {
        $this->handleGenericInstruction($opcode, $tokens);
    }

    /**
     * Handle Generic Byte Instruction
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleGenericByteInstruction(OpCode $opcode, array $tokens): void
    {
        $this->handleGenericInstruction($opcode, $tokens, RegisterGroupType::BYTE);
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
     *
     * @return integer
     */
    private function determineLocalId(): int
    {
        if ($this->importActive) {
            return $this->parentScopeId() ?? $this->currentScopeId();
        }

        return $this->currentScopeId();
    }

    private function currentScopeId(): int
    {
        return $this->scopeStack[0] ?? 1;
    }

    private function parentScopeId(): ?int
    {
        return $this->scopeStack[1] ?? null;
    }

    /**
     * 
     * Directive Processor Context API Implementation
     * 
     */

    public function currentRow(): int
    {
        return $this->currentRow;
    }

    public function currentLocalId(): int
    {
        return $this->determineLocalId();
    }

    private function setDataState(bool $active): void
    {
        $this->dataState = $active;
    }

    private function applyDirectiveEffect(DirectiveEffect $effect): void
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

                $operand = new Operand(OperandType::Number, $currentScopeId, AddressMode::Immediate);

                $this->addInstruction(InstructionFactory::directive(
                    Directive::INCLUDE_BEGIN,
                    [$operand],
                    0,
                    $this->currentRow()
                ));

            } else {
                $this->endInclude();
            }
            $this->setImportState(false);
        }

        if ($effect->tokens !== null) {
            $this->processInclude($effect->tokens);
        }
    }

    /** @param string[] $tokens */
    private function processInclude(array $tokens): void
    {
       $this->handleIncludeDirective($tokens);
    }

    public function isHandlingIncludes(): bool
    {
        return count($this->scopeStack) > 1;
    }

    private function setImportState(bool $active): void
    {
        $this->importActive = $active;
    }

    public function isImportActive(): bool
    {
        return $this->importActive;
    }

    public function addInstruction(Instruction $instruction): void
    {
        $this->results->instructions[] = $instruction;
    }

    /**
     * Begin Include injects the include Id onto the include stack (nest),
     * and returns the Id of the current include file.
     */
    private function beginInclude(): int
    {
        \array_unshift($this->scopeStack, $this->currentScopeId);

        return $this->currentScopeId;
    }

    private function endInclude(): void
    {
        if ($this->scopeStack !== []) {
            \array_shift($this->scopeStack);
        }
    }

    public function debug(Closure $provider): void
    {
        $this->debugLog($provider);
    }

    public function error(string $message): void
    {
        $this->errorLog($message);
    }

    public function warning(string $message): void
    {
        $this->warningLog($message);
    }
}