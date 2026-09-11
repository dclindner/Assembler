<?php

namespace App\Assembler\Engine;

use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\CommaLocale;
use App\Assembler\Types\Config;
use App\Assembler\Types\DataType;
use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;
use App\Assembler\Types\RegisterGroupType;
use App\Assembler\Types\RegisterType;
use App\Interpreter\Engine\Interpreter;
use App\Interpreter\Engine\Lexer;
use App\Interpreter\Engine\Parser as InterpreterParser;
use Closure;
use Exception;

/**
 * Parser Class
 * This class is responsible for parsing the candidate file into Directive, Instructions (with their respective operands), and Labels
 * with their references.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Parser implements ParserCommands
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

    private bool $print_results;

    private bool $srcListing;

    private bool $dataState;

    private bool $import_active;

    private int $include_num;

    /** @var array<int,int> */
    private array $include_nest;

    private LabelHandler $labelHandler;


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
        $this->include_nest = [];
        $this->include_num = 1;
        $this->import_active = false;
        $this->dataState = false;
        $this->print_results = $this->config->printResults;
        $this->srcListing = $this->config->srcListing;

        $this->labelHandler = new LabelHandler($this->results->labels);
    }


    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     * @return void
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
     *
     * @param string $message
     * @return void
     */
    private function errorLog(string $message): void
    {
        $this->results->errors++;
        echo 'ERROR: Line: ' . $this->currentRow . ': ' . $message;
    }

    private function warningLog(string $message): void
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
        if (!$this->print_results) return;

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

            $label = $this->parseLabel($line);

            if ($label) {
                if ($this->labelHandler->findLabelByString($label, LabelType::Global)) {
                    $this->errorLog("Duplicate Global Label Found for label '{$label}'.\n");
                    return self::PROCESSED;
                }

                // Make a Global Label to use for External references.  The label returned is a Local Label to be used for addressing.
                $new_label = $this->labelHandler->makeGlobalLabel($label, 0, LabelState::Unresolved, $this->determineLocalId());
                $this->results->instructions[] = new Instruction(new OpCode(Directive::LABEL->value), InstructionType::DIRECTIVE, [new Operand(OperandType::Label, $new_label)], 0, $this->currentRow);
            }

            return self::PROCESSED;
        }

        // Handle Local Labels
        if (str_ends_with($line, ':')) {
            $this->debugLog(fn() => "Local Label found: {$line}\n");

            $label = $this->parseLabel($line);

            if ($label) {
                $foundLabel = $this->labelHandler->findLabelByString($label, [LabelType::Local, LabelType::Extern], $this->determineLocalId());

                if ($foundLabel) {
                    $this->errorLog("Duplicate Local Label Found for label '{$label}'.\n");
                    return self::PROCESSED;
                }

                $new_label = $this->labelHandler->makeLocalLabel($label, 0, LabelState::Unresolved, $this->determineLocalId());
                $this->results->instructions[] = new Instruction(new OpCode(Directive::LABEL->value), InstructionType::DIRECTIVE, [new Operand(OperandType::Label, $new_label)], 0, $this->currentRow);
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

        if (! $this->labelHandler->validateLabelString($tokens[0])) {
            $this->errorLog("The text label for this .data segment contains invalid characters.\n");
            return self::PROCESSED;
        }

        $newLabel = $this->labelHandler->makeGlobalLabel($tokens[0], 0, LabelState::Unresolved, $this->determineLocalId());

        $dataType = DataType::tryFrom($tokens[1]);

        if (! $dataType) {
            $this->debugLog(fn() => "Token List: " . implode("|", $tokens) . "\n");
            $this->errorLog("Invalid .data segment type definition. Expected DS, DW or DB.\n");
            return self::PROCESSED;
        }

        $values = [];
        $size = 0;

        /** @var Operand[] $operands */
        $operands = [];
        $operands[] = new Operand(OperandType::DataLabel, $newLabel);

        if ($dataType->isData()) {

            $dataFields = \array_slice($tokens, 2);
            $values = [];
            $this->debugLog(fn() => "Data Values: " . \implode("|", $dataFields) . "\n");

            foreach($dataFields as $data) {
                if (\str_starts_with($data, "'") && \str_ends_with($data, "'")) {
                    $data = trim($data, "'");
                    $regex = '/^[a-zA-Z0-9]$/';
                    // Handle single quoted characters.

                    if (! preg_match($regex, $data)) {
                        $this->errorLog("Invalid {$dataType->value} character value ({$data}).\n");
                        return self::PROCESSED;
                    }

                    $data = "0x" . \dechex(ord($data));

                } else {
                    if (! (\str_starts_with($data, "(") && \str_ends_with($data, ")"))) {
                        $data = trim($data, "'");
                        // Handle single data values.
                        $regex = $dataType->validFormat();
    
                        if (! preg_match($regex, $data)) {
                            $this->errorLog("Invalid {$dataType->value} data value ({$data}).\n");
                            return self::PROCESSED;
                        }
                    }
                }

                $values[] = $data;
                $size += $dataType === DataType::DB ? 1 : 2;
            }

            if ($size % 2 !== 0) {
                $values[] = "0x00";
                $size += 1;
            }

            $operands = \array_merge($operands, array_map(fn($value) => $this->parseDataValue($value, $dataType === DataType::DW), $values));

        } else {
            $num_nulls_needed = 0;
            $tokens = \array_slice($tokens, 2);
            $regex = $dataType->validFormat();
            $lastByteValue = null;

            $this->debugLog(fn() => "String Values: " . implode("|", $tokens) . "\n");

            foreach($tokens as $token) {
                if (\is_null($this->parseNumberValue($token))) {
                    $token = trim($token, "\"'");
                    if (!\preg_match($regex, $token)) {
                        $this->errorLog("Invalid {$dataType->value} string value ({$token}).\n");
                        return self::PROCESSED;
                    }

                    $operands[] = new Operand(OperandType::DataString, $token, AddressMode::Immediate);
                    $size += strlen($token);
                    $lastByteValue = ord(substr($token, -1));
                } else {
                    $byteOperand = $this->parseDataValue($token, false);
                    $lastByteValue = $byteOperand->value;
                    $operands[] = $byteOperand;
                    $size += 1;
                }
            }

            if ($lastByteValue !== 0) {
                $num_nulls_needed = 1;
            }

            if (($size + $num_nulls_needed) % 2 !== 0) {
                $num_nulls_needed += 1;
            }

            $size += $num_nulls_needed;

            for ($n = $num_nulls_needed; $n > 0; $n--) {
                $operands[] = new Operand(OperandType::DataByte, 0, AddressMode::Immediate);
            }
        }

        $this->results->instructions[] = new Instruction(new OpCode(".data"), InstructionType::DATA, $operands, $size, $this->currentRow);

        return self::PROCESSED;
    }

    /**
     * Parse a Label
     *
     * @param string $label
     * @return string|null
     */
    private function parseLabel(string $label): string|null
    {
        $label = \preg_replace('/:+$/', '', $label);

        if (empty($label)) {
            $this->errorLog("The label is not valid and contains no characters.\n");
            return null;
        }

        if (!$this->labelHandler->validateLabelString($label)) {
            $this->errorLog("The label ({$label}) contains invalid characters.\n");
            return null;
        }

        return $label;
    }

    /**
     * Parse a Label Reference
     *
     * @param string $label
     * @return string|null
     */
    private function parseReference(string $label): string|null
    {
        if (empty($label)) {
            $this->errorLog("An empty label reference is not valid.\n");
            return null;
        }

        if (!$this->labelHandler->validateLabelString($label)) {
            $this->errorLog("The label reference ({$label}) contains invalid characters.\n");
            return null;
        }

        return $label;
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

        // Handle Directive

        $directive = Directive::tryFrom($tokens[0]);

        if (!$directive) {
            $this->errorLog("Unknown directive found: {$line}\n");
            return self::PROCESSED;
        }

        $this->debugLog(fn() => "Directive found: {$line}\n");

        $operands = array_slice($tokens, 1);

        $this->dataState = false;

        if ($directive->handler()) {
            $handlerMethod = $directive->handler();

            if (method_exists($this, $handlerMethod)) {
                $this->$handlerMethod($directive, $operands);
                return self::PROCESSED;
            } else {
                $this->errorLog("Handler method {$handlerMethod} not implemented for directive {$directive->value}\n");
            }
        }

        $this->results->instructions[] = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands), 0, $this->currentRow);

        $this->results->directives[] = $line;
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
     * Parse Number Values
     * Supports Hex, Binary and Octal representations, alongside normal integers.
     *
     * @param string $token
     * @return integer|null
     */
    private function parseNumberValue(string $token): ?int
    {
        if (str_starts_with($token, '0x')) {
            if (! preg_match('/^0x[0-9a-fA-F]+$/', $token)) return null;
            return (int) hexdec($token);
        }

        if (str_starts_with($token, '0b')) {
            if (! preg_match('/^0b[0-1]+$/', $token)) return null;
            return (int) bindec($token);
        }

        if (str_starts_with($token, '0o')) {
            if (! preg_match('/^0o[0-7]+$/', $token)) return null;
            return (int) octdec($token);
        }

        if (is_numeric($token)) {
            return (int) $token;
        }

        return null;
    }

    /**
     * Parse an Immediate Value
     *
     * @param string $token
     * @return Operand
     */
    private function parseImmediateValue(string $token): Operand
    {
        // Check for and handle Math & Logical Expressions
        if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
            return $this->extractExpressionOperand($token);
        }

        // Check for a Number Value.
        $value = $this->parseNumberValue($token);

        if (! \is_null($value)) {
            return new Operand(OperandType::Number, $value, AddressMode::Immediate);
        }

        // Skip Registers as registers are not valid for immediate values.
        if (RegisterType::validRegisterString($token)) {
            return new Operand(OperandType::Unknown, 0);
        }

        // Check if the token is a valid label reference
        $validatedLabel = $this->parseReference($token);

        if (! $validatedLabel) {
            return new Operand(OperandType::Unknown, 0);
        }

        if ($candidate = $this->labelHandler->findLabelByString($validatedLabel, [LabelType::Local, LabelType::Extern], $this->determineLocalId())) {
            // Found a Local reference
            $this->debugLog(fn() => "Found Local/Extern Label ({$candidate->value}) for Immediate reference.\n");
            $newLabel = $this->labelHandler->makeLabelReference($validatedLabel, $this->determineLocalId());
        } else {
            // If it's not a defined label, treat it as unresolved for now as it could be a forward label reference.
            $this->debugLog(fn() => "Unable to find Resolvable Label ({$validatedLabel}) for Immediate reference.\n");
            $newLabel = $this->labelHandler->makeUnresolvedLabel($validatedLabel, 0, $this->determineLocalId());
        }

        return new Operand(OperandType::Label, $newLabel, AddressMode::Immediate);
    }

    /**
     * Parse a Data Value
     *
     * @param string $token
     * @param bool $word
     * @return Operand
     */
    private function parseDataValue(string $token, bool $word = true ): Operand
    {
        if (\str_starts_with($token, "(") && \str_ends_with($token, ")")) {
            // Handle Expression
            return $this->extractExpressionOperand($token);
        }

        $number = $this->parseNumberValue($token);

        if (!is_null($number)) {
            if ($word) {
                if ($number > 65535) {
                    $this->errorLog("Data Word value exceeds maximum word value (65535): {$token}\n");
                    return new Operand(OperandType::Unknown, 0);
                }
                return new Operand(OperandType::DataWord, $number, AddressMode::Immediate);
            } else {
                if ($number > 255) {
                    $this->errorLog("Data Byte value exceeds maximum byte value (255): {$token}\n");
                    return new Operand(OperandType::Unknown, 0);
                }
                return new Operand(OperandType::DataByte, $number, AddressMode::Immediate);
            }
        }

        $this->errorLog("Invalid data value: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    /**
     * Parse a Register Value
     *
     * @param string $token
     * @param RegisterGroupType $registerGroup
     * @return Operand
     */
    private function parseRegister(string $token, RegisterGroupType $registerGroup): Operand
    {
        $this->debugLog(fn() => "Parsing register: '{$token}'\n");

        if (RegisterType::validRegisterStringForType($token, $registerGroup)) {
            $register = RegisterType::from($token);

            return new Operand(OperandType::Register, $register, AddressMode::Register);
        }

        $this->errorLog("Invalid " . $registerGroup->name . " register: {$token}\n");

        return new Operand(OperandType::Unknown, 0);
    }

    /**
     * Parse Destination Token, Validating Operand
     *
     * @param string $token
     * @param AddressMode[] $validAddressModes
     * @return Operand
     */
    private function parseDestinationOperand(string $token, array $validAddressModes, RegisterGroupType $registerGroup = RegisterGroupType::WORD): Operand
    {
        $this->debugLog(fn() => "Parsing destination operand: '{$token}'\n");

        // Check for register indirect or memory direct addressing (e.g., [0x8000] or [Ax])
        if (str_starts_with($token, '[') && str_ends_with($token, ']')) {
            return $this->extractIndirectOperand($token, $validAddressModes, RegisterGroupType::WORD);
        }

        $registerOperand = $this->parseRegister($token, $registerGroup);

        if ($registerOperand->type === OperandType::Register && in_array(AddressMode::Register, $validAddressModes)) {
            return $registerOperand;
        }

        $this->errorLog("Invalid destination operand: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    /**
     * Extract an Expression Operand from a string.
     *
     * @param string $expression
     * @return Operand
     */
    private function extractExpressionOperand(string $expression): Operand
    {
        try {
            $lexer = new Lexer($expression);
            $tokens = $lexer->generate_tokens();

            $this->debugLog(fn(): string => "Lexed Expression Tokens: ". \implode('|', $tokens) . "\n");

            $parser = new InterpreterParser($tokens);
            $expression = $parser->parse();
        } catch (Exception $e) {
            $this->errorLog($e->getMessage() . "\n");
            $this->errorLog("Invalid Expression operand: {$expression}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        try {
            // Evaluate the expression if it can be evaluated.
            $interpreter = new Interpreter($expression, $this->labelHandler);
            $expression->value = $interpreter->interpret()->value;
            $this->debugLog(fn(): string => "Expression was evaluated to: ". $expression->value . "\n");
        } catch (Exception $e) {
            $this->debugLog(fn(): string => $e->getMessage() . "\n");
        }

        return new Operand(OperandType::Expression, $expression, AddressMode::Immediate);
    }

    /**
     * Extract an Indirect Operand from a Token
     *
     * @param string $token
     * @param AddressMode[] $validAddressModes
     * @return Operand
     */
    private function extractIndirectOperand(string $token, array $validAddressModes, RegisterGroupType $registerGroup): Operand
    {
            $innerToken = trim($token, '[]');

            $immediateOperand = $this->parseImmediateValue($innerToken);
            
            if ($immediateOperand->mode === AddressMode::Immediate) {
                $immediateOperand->mode = AddressMode::MemoryDirect;
                return $immediateOperand;
            }

            if (RegisterType::validWordRegisterString($innerToken)) {
                $registerOperand = $this->parseRegister($innerToken, $registerGroup);

                if (in_array(AddressMode::RegisterIndirect, $validAddressModes)) {
                    return new Operand(OperandType::Register, $registerOperand, AddressMode::RegisterIndirect);
                }
            }

            $this->errorLog("Invalid indirect operand: {$innerToken}\n");
            return new Operand(OperandType::Unknown, 0);
    }

    /**
     * Parse the Source Token, Validating Operand
     *
     * @param string $token
     * @param AddressMode[] $validAddressModes
     * @return Operand
     */
    private function parseSourceOperand(string $token, array $validAddressModes, RegisterGroupType $registerGroup = RegisterGroupType::WORD): Operand
    {
        $this->debugLog(fn() => "Parsing source operand: '{$token}'\n");
        $this->debugLog(fn() => "Valid address modes for this instruction: " . implode(', ', array_map(fn($mode) => $mode->name, $validAddressModes)) . "\n");

        // Check for register indirect addressing (e.g., [Ax])
        if (str_starts_with($token, '[') && str_ends_with($token, ']')) {
            return $this->extractIndirectOperand($token, $validAddressModes, RegisterGroupType::WORD);
        }

        // Check for and handle Math & Logical Expressions
        if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
            return $this->extractExpressionOperand($token);
        }

        // Check for an immediate ('#') operand
        if (str_starts_with($token, '#')) {
            $token = substr($token, 1);
            $immediateOperand = $this->parseImmediateValue($token);

            $this->debugLog(fn() => "Parsed immediate operand: {$immediateOperand}\n");

            if ($immediateOperand->type !== OperandType::Unknown && in_array(AddressMode::Immediate, $validAddressModes)) {
                return $immediateOperand;
            }

            $this->errorLog("Invalid immediate operand: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        // Check for Program Label
        $immediateOperand = $this->parseImmediateValue($token);

        if ($immediateOperand->type === OperandType::Label) {
            return $immediateOperand;
        }

        // Otherwise, treat it as a regular register
        return $this->parseRegister($token, $registerGroup);
    }

    /**
     * Parse an Indexed Register Token, Validating the Indexed Operand
     *
     * @param string $token
     * @return Operand|Operand[]
     */
    private function parseIndexedRegisterOperand(string $token, RegisterGroupType $registerGroup): Operand|array
    {
        // Check for indexed register addressing (e.g., [Ax + Ix])
        if (! (str_starts_with($token, '[') && str_contains($token, '+') && str_ends_with($token, ']'))) {
            $this->errorLog("Invalid indexed register operand format: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        $innerToken = trim($token, '[]');

        [$regPart, $offsetPart] = array_map('trim', explode('+', $innerToken));

        $registerOperand = $this->parseRegister($regPart, $registerGroup);
        $offsetOperand = $this->validateIndexRegisterOperand($offsetPart);

        if (! ($registerOperand->type === OperandType::Register && $offsetOperand->type === OperandType::Register)) {
            $this->errorLog("Invalid indexed register operand: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        $registerOperand->mode = AddressMode::RegisterIndirect;

        return [
            $registerOperand,
            $offsetOperand
        ];
    }

    /**
     * Validate an Indexed Register Token
     *
     * @param string $token
     * @return Operand
     */
    private function validateIndexRegisterOperand(string $token): Operand
    {
        if (! str_starts_with($token, 'Ix')) {
            $this->errorLog("Invalid index register operand: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        return new Operand(OperandType::Register, RegisterType::Ix);
    }

    //
    // Handler methods for specific instructions with complex operand parsing
    //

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

        $operand = $this->parseImmediateValue($tokens[1]);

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
        $ocName = \strtoupper($opcode->mnemonic);

        $this->debugLog(fn() => "Handling {$ocName} instruction with tokens: " . implode('|', $tokens) . "\n");

        $destToken = $tokens[1];

        if ($tokens[2] !== ',') {
            $this->errorLog("A comma must follow the destination operand: '{$destToken}'.\n");
            return;
        }

        $destOperand = $this->parseRegister($destToken, RegisterGroupType::BYTEWORD);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("{$ocName} instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (can be a register, immediate value, or memory reference)
        $srcOperand = $this->parseSourceOperand($tokens[3], $opcode->smode, RegisterGroupType::BYTEWORD);

        if (!in_array($srcOperand->mode, [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect])) {
            $this->errorLog("{$ocName} instruction source operand must be a register, immediate value, indirect register, or memory reference.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], \in_array($srcOperand->mode, [AddressMode::Register, AddressMode::RegisterIndirect]) ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO, $this->currentRow);
    }

    /**
     * Handle Load Index Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @return void
     */
    private function handleLoadIndexed(OpCode $opcode, array $tokens, RegisterGroupType $type = RegisterGroupType::BYTEWORD): void
    {
        $this->handleIndexedInstruction($opcode, $tokens, CommaLocale::REGISTER);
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
     * Handle Indexed Instruction Retokenization
     * Given a set of tokens for an Indexed Instruction, retokenize the list
     * into the three parts of the instruction.
     *
     * @param string[] $tokens
     * @return array{string[],CommaLocale}
     */
    private function handleIndexedInstructionRetokenization(array $tokens): array
    {
        // Extract the indexed register pair and rebuild tokens array
        $commaFound = CommaLocale::NONE;
        $indexToken = [];
        $newTokens = [];

        $newTokens[] = $tokens[0]; // Opcode

        if (\str_starts_with($tokens[1], '[') && \str_ends_with($tokens[1], ']')) {
            // Destination Operand
            $commaFound = CommaLocale::INDEXED;
            $indexToken[] = $tokens[1];
        } elseif (\str_starts_with($tokens[3], '[') && \str_ends_with($tokens[3], ']')) {
            // Source Operand
            $commaFound = CommaLocale::REGISTER;
            $indexToken[] = $tokens[3];
        } else {
            return [[], CommaLocale::NONE];
        }

        if ($tokens[2] !== ',') {
            return [[], CommaLocale::NONE];
        }

        $newTokens[] = $tokens[1];
        $newTokens[] = $tokens[3];

        $this->debugLog(fn() => "Found Index Operand " . implode(" ", $indexToken) . ".\n");

        $this->debugLog(fn() => "New Tokens List: [" . implode("|", $newTokens) . "].\n");

        return [$newTokens, $commaFound];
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
        $this->handleIndexedInstruction($opcode, $tokens, CommaLocale::INDEXED);
    }

    /**
     * Handle Indexed Instructions
     *
     * @param OpCode $opcode
     * @param array<string> $tokens
     * @param CommaLocale $commaLocation
     * @return void
     */
    private function handleIndexedInstruction(OpCode $opcode, array $tokens, CommaLocale $commaLocation): void
    {
        $ocName = \strtoupper($opcode->mnemonic);

        $this->debugLog(fn() => "Handling {$ocName} instruction with tokens: " . implode('|', $tokens) . "\n");

        [$newTokens, $commaFound] = $this->handleIndexedInstructionRetokenization($tokens);

        if (empty($newTokens)) {
            $this->errorLog("Invalid indexed register operand format for {$opcode->mnemonic} instruction.\n");
            return;
        }

        if ($commaFound !== $commaLocation) {
            $this->errorLog("{$ocName} instruction destination operand must be followed by a comma.'{$tokens[1]}'.\n");
            return;
        }

        $registerOperandIndex = $commaLocation === CommaLocale::REGISTER ? 1 : 2;
        $IndexedOperandIndex = $commaLocation === CommaLocale::REGISTER ? 2 : 1;

        $registerOperand = $this->parseRegister($newTokens[$registerOperandIndex], RegisterGroupType::BYTEWORD);

        if ($registerOperand->type !== OperandType::Register) {
            $target = $commaLocation === CommaLocale::REGISTER ? "destination" : "source";
            $this->errorLog("{$ocName} instruction {$target} operand must be a register.\n");
            return;
        }

        $indexedOperand = $this->parseIndexedRegisterOperand($newTokens[$IndexedOperandIndex], RegisterGroupType::WORD);

        if (is_array($indexedOperand)) {
            $operands = $commaLocation === CommaLocale::REGISTER ? [$registerOperand, ...$indexedOperand] : [...$indexedOperand, $registerOperand];
            $instruction = new Instruction($opcode, InstructionType::INSTRUCTION, $operands, OpCode::OPCODE_SIZE_ONE, $this->currentRow);

            $this->debugLog(fn(): string => "Index Operands: " . \implode("|", $operands) . "\n");

            $numberOfOperands = count($instruction->operands);
            if (!$this->checkRequiredOperands($opcode, $numberOfOperands, $newTokens)) {
                return;
            }
        } else {
            $target = $commaLocation === CommaLocale::REGISTER ? "source" : "destination";
            $this->errorLog("{$ocName} instruction {$target} operand must be an indexed register expression.\n");
            return;
        }

        $this->results->instructions[] = $instruction;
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
        if (!$this->checkRequiredOperands($opcode, count($tokens) - 1, $tokens)) {
            return;
        }

        if ($tokens[2] !== ',') {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        // Parse the destination operand (must be a memory reference)
        $destOperand = $this->parseDestinationOperand($tokens[1], $opcode->dmode);

        if (!in_array($destOperand->mode, [AddressMode::MemoryDirect, AddressMode::RegisterIndirect])) {
            $this->debugLog(fn() => "STORE instruction destination operand not valid. " . $destOperand . "\n");
            $this->errorLog("STORE instruction destination operand must be either a memory reference or register.\n");
            return;
        }

        // Parse the source operand (must be a register)
        $srcOperand = $this->parseSourceOperand($tokens[3], $opcode->smode, RegisterGroupType::BYTEWORD);

        if (!in_array($srcOperand->type, [OperandType::Register])) {
            $this->errorLog("STORE instruction source operand must be a register.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], \in_array($destOperand->mode, [AddressMode::Register, AddressMode::RegisterIndirect]) ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO, $this->currentRow);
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
        $numOfTokens = count($tokens) - 1;  // Skip OpCode

        if (!$this->checkRequiredOperands($opcode, $numOfTokens, $tokens)) {
            return;
        }

        $token = $tokens[$currentToken];

        if ($numOfTokens > 2) {
            if ($tokens[2] !== ',') {
                $this->errorLog("A comma must follow the destination operand '{$token}'.\n");
                return;
            }
        }

        if (!in_array(AddressMode::NotApplicable, $opcode->dmode)) {
            // Parse the destination operand
            $destOperand = $this->parseDestinationOperand($token, $opcode->dmode, $registerGroup);

            if ($destOperand->type !== OperandType::Register) {
                $this->errorLog("{$opcode->mnemonic} instruction destination operand must be a register.\n");
                return;
            }
            $currentToken += 2;
            $operands[] = $destOperand;
        }

        if (!in_array(AddressMode::NotApplicable, $opcode->smode)) {
            // Parse the source operand (can be a register or immediate value)
            $srcOperand = $this->parseSourceOperand($tokens[$currentToken], $opcode->smode);

            if (!in_array($srcOperand->mode, [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect])) {
                $this->errorLog("{$opcode->mnemonic} instruction source operand must be a register or an immediate value.\n");
                return;
            }

            $operands[] = $srcOperand;

            $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, $operands, $srcOperand->type === OperandType::Register ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO, $this->currentRow);
            return;
        } else {
            if (\in_array(AddressMode::Immediate, $opcode->smode)) {
                // Special case: Increment / Decrement / Shift OPs can include an immediate value for the amount of increment/decrement.
                if (\array_key_exists($currentToken, $tokens)) {
                    $srcOperand = $this->parseSourceOperand($tokens[$currentToken], $opcode->smode);

                    if (!in_array($srcOperand->mode, [AddressMode::Immediate])) {
                        $this->errorLog("{$opcode->mnemonic} instruction source operand must be an immediate value.\n");
                        return;
                    }

                    if ($srcOperand->value < 0 || $srcOperand->value > 15) {
                        $this->errorLog("{$opcode->mnemonic} instruction source operand must be a value between 0 and 15.\n");
                        return;
                    }

                    $operands[] = $srcOperand;
                }
            }
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, $operands, OpCode::OPCODE_SIZE_ONE, $this->currentRow);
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
     * Handle Import Directive
     *
     * This function is intended to designate that Global Labels should be managed
     * as if they were defined within the file importing them.  It is ignored when
     * the file is not being included in another file.  This only affects .define
     * directives.
     *
     * @param Directive $directive
     * @param string[] $tokens
     * @return void
     */
    private function handleImportDirective(Directive $directive, array $tokens): void
    {
        if (count($tokens) > 0) {
            $this->errorLog(".import directives do not require any operands.\n");
            return;
        }

        // Ignore directive when not part of an included file.
        if (count($this->include_nest) === 0) {
            return;
        }

        $this->import_active = true;
        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, [], 0, $this->currentRow);

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle Include Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleIncludeDirective(Directive $directive, array $tokens): void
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

        $this->include_num++;
        $this->results->imports[$this->include_num] = $filename;

        $lines = explode("\n", $fileContents);
        $lineCount = count($lines);

        // Add encapsulating directives & and adjust lineCount.
        \array_unshift($lines, '.include_begin ' . $this->include_num);
        $lines[] = '.include_end';
        $lineCount += 2;

        $this->debugLog(fn() => "Merging included file of length {$lineCount} into program at line {$this->currentRow}.\n");

        \array_splice($this->lines, $this->currentRow, 0, $lines);

        $this->debugLog(fn() => "Imported file ({$filename}) into program at line {$this->currentRow}.\n");

        $this->lineCount += $lineCount;
    }

    /**
     * Handle Include Begin Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleIncludeBeginDirective(Directive $directive, array $tokens): void
    {
        \array_unshift($this->include_nest, $this->include_num);
        $this->import_active = false;

        $this->debugLog(fn(): string => "Handling Include Begin Directive (scope: {$this->include_num})\n");

        $operand = new Operand(OperandType::Number, $this->include_num, AddressMode::Immediate);

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, [$operand], 0, $this->currentRow);

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle Include End Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleIncludeEndDirective(Directive $directive, array $tokens): void
    {
        \array_shift($this->include_nest);
        $this->import_active = false;

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, [], 0, $this->currentRow);

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle Origin Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleOriginDirective(Directive $directive, array $tokens): void
    {
        if (count($tokens) != 1) {
            $this->errorLog("The .origin directive requires one operand.\n");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $tokens), 0, $this->currentRow);

        if ($instruction->operands[0]->isImmediate() && $instruction->operands[0]->isNumber()) {
            $instruction->address = $instruction->operands[0]->value;
        } else {
            $this->errorLog("Invalid address value for .origin directive.\n");
        }

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle Code Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleCodeDirective(Directive $directive, array $tokens): void
    {
        if (count($this->include_nest) > 0) {
            $this->warningLog(".code directives are ignored in included files.\n");
            return;
        }

        if (count($tokens) > 1) {
            $this->errorLog("The .code directive cannot support more than one operand.\n");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $tokens), 0, $this->currentRow);

        if (\key_exists(0, $tokens)) {
            if ($instruction->operands[0]->isImmediate() && $instruction->operands[0]->isNumber()) {
                $instruction->address = $instruction->operands[0]->value;
            } else {
                $this->errorLog("Invalid address value for .code directive.\n");
                return;
            }
        }

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle End Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleEndDirective(Directive $directive, array $tokens): void
    {
        if (count($tokens) > 0) {
            $this->errorLog("The .end directive stands alone without operands.\n");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, [], 0, $this->currentRow);

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;
    }

    /**
     * Handle Extern References
     * When defined, label candidates are not nested, but are treated as forward references to be
     * resolved later.
     *
     * @param Directive $directive
     * @param string[] $tokens
     * @return void
     */
    private function handleExternDirective(Directive $directive, array $tokens): void
    {
        $this->debugLog(fn() => "Processing Tokens: " . implode("|", $tokens) . "\n");

        if (empty($tokens)) {
            $this->errorLog("The .external directive requires a directive and at least one operand.\n");
            return;
        }

        foreach($tokens as $token) {
            if ($token === ',') continue;
            
            $label = $this->parseLabel($token);

            if (!$label) {
                $this->errorLog("The .extern directive contains an invalid definition ({$token[0]}).\n");
                return;
            }

            // Should create an extern entry, that ultimately has to be resolved to a global label.
            $this->labelHandler->makeExternLabel($label, $this->determineLocalId());
        }

        return;
    }

    /**
     * Handle Define Directive
     * Creates a label with a specific memory address.
     *
     * @param Directive $directive
     * @param string[] $tokens
     * @return void
     */
    private function handleDefineDirective(Directive $directive, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->debugLog(fn() => "Processing Tokens: " . implode("|", $tokens) . "\n");
            $this->errorLog("The .define directive requires a formatted assigment statement.\n");
            return;
        }

        // First: take the label (left-side of assignment, and create a Label object)

        $label = $this->parseLabel($tokens[0]);

        if (\is_null($label)) {
            $this->errorLog("The .define directive contains an invalid label.\n");
            return;
        }

        // Validate that the next token is an '='.
        if ($tokens[1] !== '=') {
            $this->errorLog("The .define directive is not a valid assignment.\n");
            return;
        }

        $operand = $this->parseImmediateValue($tokens[2]);

        if (! $operand->isImmediate()) {
            $this->errorLog("The .define directive contains an invalid value definition.\n");
            return;
        }

        $id = $this->determineLocalId();
        $this->debugLog(fn() => ".define of type {$operand->type->name} being created with localId: {$id}\n");

        $is_number = $operand->isNumber() || ($operand->isExpression() && ! \is_null($operand->value->value)); 
        $this->debugLog(fn() => "IS_NUMBER: " . ($is_number ? "TRUE" : "FALSE") . ", for type: {$operand->type->name}.\n");

        $new_label = $this->labelHandler->makeGlobalLabel($label, 
            $operand->isNumber()
                ? $operand->value
                : ($operand->isExpression()
                    ? $operand->value->value ?? 0
                    : 0
                ), 
            $is_number ? LabelState::Resolved : LabelState::Unresolved, 
            $id, $this->import_active);

        $this->results->instructions[] = new Instruction(new OpCode(Directive::DEFINE->value), 
            InstructionType::DIRECTIVE, 
            [
                new Operand(OperandType::Label, $new_label), 
                $operand
            ],
            0, $this->currentRow
        );

        return;
    }

    /**
     * Determine Local Id
     *
     * When an importation of an include file is active by a .import directive,
     * and the include_nest list has more than one entry, the localId should be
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
        return $this->import_active ? (\key_exists(1, $this->include_nest) ? $this->include_nest[1] : 1) : ($this->include_nest[0] ?? 1);
    }

    /**
     * Handle Data Directive
     *
     * @param Directive $directive
     * @param array<string> $tokens
     * @return void
     */
    private function handleDataDirective(Directive $directive, array $tokens): void
    {
        // Consume additional lines until the .code directive is reached by setting dataState to true.
        // These lines are for static data defined and stored in a block of contiguous memory outside of the code segment.

        // The format is as follows:
        //      - Label
        //      - Size (i.e. DW, DB)
        //      - Multiple data elements.
        // This pattern can repeat.

        /** @var Operand[] $operands */
        $operands = array_map([$this, 'parseImmediateValue'], $tokens);
        $address = 0;

        if (count($operands) === 1) {
            if ($operands[0]->isImmediate() && $operands[0]->isNumber()) {
                $address = $operands[0]->value;
            } else {
                $this->errorLog("Invalid address value for .rodata directive.\n");
            }
        } elseif (count($operands) === 0) {
            // Assume Auto Assignment
            $this->debugLog(fn(): string => "Auto Address assignment for .rodata directive.\n");
        } else {
            $this->errorLog("The .rodata directive accepts only one address.\n");

            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, $operands, 0, $this->currentRow);
        $instruction->address = $address;

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->currentLine;

        $this->dataState = true;
    }
}