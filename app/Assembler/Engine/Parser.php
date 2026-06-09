<?php

namespace App\Assembler\Engine;

use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Types\AddressModes;
use App\Assembler\Types\Directives;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\Label;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

/**
 * Parser Class
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Parser implements ParserCommands
{
    private bool $debug;
    private bool $error;

    private int $currentLine;
    private array $lines;
    private int $lineCount;
    public ParseResults $results;

    private bool $dataState;
    private bool $print_results;


    public function __construct(bool $debug = false, bool $print_results = false)
    {
        $this->currentLine = 1;
        $this->lines = [];
        $this->lineCount = 0;
        $this->results = new ParseResults();
        $this->results->state = "Parsing";
        $this->debug = $debug;
        $this->error = true;
        $this->dataState = false;
        $this->print_results = $print_results;
    }

    private function debugLog(string $message): void
    {
        if ($this->debug) {
            echo 'DEBUG: Line: ' . $this->currentLine . ': ' . $message;
        }
    }

    private function errorLog(string $message): void
    {
        if ($this->error) {
            $this->results->errors++;
            echo 'ERROR: Line: ' . $this->currentLine . ': ' . $message;
        }
    }

    public function parse(string $fileContents): ParseResults
    {
        $this->getLines($fileContents);

        while ($this->currentLine < $this->lineCount + 1) {

            if ($this->skip()) {
                $this->currentLine++;
                continue;
            }

            // Check for Directives
            if ($this->processDirectives()) {
                $this->currentLine++;
                continue;
            }

            // Check for Labels
            if ($this->processLabels()) {
                $this->currentLine++;
                continue;
            }

            if ($this->dataState) {
                if ($this->processData()) {
                    $this->currentLine++;
                    continue;
                }
            }
                        
            $this->debugLog("Line {$this->currentLine}: {$this->lines[$this->currentLine - 1]}\n");

            $this->parseInstruction($this->lines[$this->currentLine - 1]);
            $this->currentLine++;
        }

        $this->debugLog("Parsing complete.\n");
        $this->debugLog("Total Valid Instructions Processed: " . count($this->results->instructions) . "\n");

        if ($this->print_results) {
            echo $this->results;
        }

        return $this->results;
    }

    private function getLines(string $contents): void
    {
        $this->lines = explode("\n", $contents);
        $this->lineCount = count($this->lines);
    }

    private function processLabels(): bool
    {
        if (str_ends_with($this->lines[$this->currentLine - 1], ':')) {
            // Handle Labels
            $this->debugLog("Label found: {$this->lines[$this->currentLine - 1]}\n");
            $label = rtrim($this->lines[$this->currentLine - 1], ':');

            if (!empty($label)) {
                $this->results->instructions[] = new Instruction(new OpCode(Directives::LABEL->value), InstructionType::DIRECTIVE, [new Operand(OperandType::Label, $label)]);
                $this->results->labels[] = new Label($label, 0);
            }

            return true;
        }

        return false;
    }

    private function processData(): bool
    {
        $tokens = explode(" ", $this->lines[$this->currentLine - 1]);

        if (!\preg_match("/^[a-zA-Z0-9_-]+$/", $tokens[0])) {
            $this->errorLog("The text label for this .data segment contains invalid characters.\n");
            return true;
        }

        $variableName = trim($tokens[0]);
        $this->results->labels[] = new Label($variableName, 0);
        
        if (!\in_array($tokens[1], ["DW", "DB"])) {
            $this->errorLog("Invalid .data segment type definition. Expected DW or DB.\n");
            return true;
        }

        $dataType = trim($tokens[1]);

        $dataFields = \array_slice($tokens, 2);

        $values = [];

        foreach($dataFields as $data) {
            if (!preg_match('/^0x[0-9a-fA-F]+$/', trim($data, ','))) {
                $this->errorLog("Invalid hexadecimal data value.\n");
                return true;
            }
            $values[] = trim($data, ",");
        }

        $operands = \array_merge([new Operand(OperandType::DataLabel, $variableName)], array_map([$this, 'parseDataValue'], $values));
        
        $this->results->instructions[] = new Instruction(new OpCode(".data"), InstructionType::DATA, $operands );

        return true;
    }

    private function processDirectives(): bool
    {
        if (str_starts_with($this->lines[$this->currentLine - 1], '.')) {

            // Handle Directives
            
            $directive = Directives::tryFrom(explode(' ', $this->lines[$this->currentLine - 1])[0]);

            if (!$directive) {
                $this->errorLog("Unknown directive found: {$this->lines[$this->currentLine - 1]}\n");
                return true;
            }

            $this->debugLog("Directive found: {$this->lines[$this->currentLine - 1]}\n");
            
            $operands = array_slice(explode(' ', $this->lines[$this->currentLine - 1]), 1);

            $this->dataState = false;

            if ($directive->handler()) {
                $handlerMethod = $directive->handler();

                if (method_exists($this, $handlerMethod)) {
                    $this->$handlerMethod($directive, $operands);
                    return true;
                } else {
                    $this->errorLog("Handler method {$handlerMethod} not implemented for directive {$directive->value}\n");
                }
            }

            $this->results->instructions[] = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands));

            $this->results->directives[] = $this->lines[$this->currentLine - 1];
            return true;
        }

        return false;
    }

    private function skip(): bool
    {
        // Strip Whitespace
        $this->lines[$this->currentLine - 1] = trim($this->lines[$this->currentLine - 1]);

        // Skip Empty Lines
        if (empty($this->lines[$this->currentLine - 1])) {
            // $this->currentLine++;
            return true;
        }

        // Skip Comments
        if (str_starts_with($this->lines[$this->currentLine - 1], '//')) {
            // $this->currentLine++;
            return true;
        }

        // Skip Inline Comments
        if (str_contains($this->lines[$this->currentLine - 1], '//')) {
            $this->lines[$this->currentLine - 1] = trim(explode('//', $this->lines[$this->currentLine - 1])[0]);
        }

        // Skip Multiline Comments
        if (str_starts_with($this->lines[$this->currentLine - 1], '/*')) {
            while (!str_contains($this->lines[$this->currentLine - 1], '*/')) {
                if ($this->currentLine > $this->lineCount) {
                    $this->debugLog("Unclosed multiline comment.\n");
                    return true;
                }
                $this->currentLine++;
            }
            return true;
        }

        return false;
    }

    private function parseInstruction(string $line): void
    {
        $this->debugLog("Parsing instruction: {$line}\n");

        $tokens = explode(' ', $line);

        $opcode = OpCode::fromMnemonic($tokens[0]);

        if (!$opcode) {
            $this->errorLog("Unknown instruction found: {$tokens[0]}\n");
            return;
        }

        if ($opcode->handler) {
            $handlerMethod = $opcode->handler;

            if (method_exists($this, $handlerMethod)) {
                $this->$handlerMethod($opcode, $tokens);
            } else {
                $this->errorLog("Handler method {$handlerMethod} not implemented for instruction {$opcode->mnemonic}\n");
            }
            return;
        }   

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, []);
    }

    private function parseImmediateValue(string $token): Operand
    {
        if (str_starts_with($token, '0x')) {
            return new Operand(OperandType::Immediate, hexdec($token));
        }
        
        if (str_starts_with($token, '0b')) {
            return new Operand(OperandType::Immediate, bindec($token));
        }
        
        if (str_starts_with($token, '0o')) {
            return new Operand(OperandType::Immediate, octdec($token));
        }
        
        if (is_numeric($token)) {
            return new Operand(OperandType::Immediate, (int) $token);
        }

        // Skip Registers here.
        if ($this->validRegister($token)) {
            return new Operand(OperandType::Unknown, 0);
        }
        
        if (is_string($token)) {
            // Check if the token is a defined label
            if (array_find($this->results->labels, function ($label) use ($token) {
                return $label->value === $token;
            })) {
                return new Operand(OperandType::Label, $token);
            }

            // If it's not a defined label, treat it as text for now (could be a forward reference)
            return new Operand(OperandType::Text, $token);
        }
        
        $this->errorLog("Invalid immediate value: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    private function parseDataValue(string $token): Operand
    {
        if (str_starts_with($token, '0x')) {
            return new Operand(OperandType::Data, hexdec($token));
        }
        
        $this->errorLog("Invalid data value: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    private function validRegister(string $token): bool
    {
        $validRegisters = ['Ax', 'Bx', 'Cx', 'Dx', 'SW', 'Ix', 'Dh', 'Dl'];

        return in_array($token, $validRegisters);
    }

    private function validSpecialRegister(string $token): bool
    {
        $specialRegisters = ['PC', 'SP', 'SR'];

        return in_array($token, $specialRegisters);

    }

    private function parseRegister(string $token, bool $includeSpecialRegisters = false): Operand
    {

        $this->debugLog("Parsing register: '{$token}'\n");

        if ($this->validRegister($token)) {
            return new Operand(OperandType::Register, $token);
        }

        if ($includeSpecialRegisters && $this->validSpecialRegister($token)) {
            return new Operand(OperandType::Register, $token);
        }

        $this->errorLog("Invalid register name: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    private function parseDestinationOperand(string $token, array $validAddressModes): Operand
    {
        $this->debugLog("Parsing destination operand: '{$token}'\n");

        // Check for register indirect addressing (e.g., [0x8000] or [Ax])
        if (str_starts_with($token, '[') && str_ends_with($token, ']')) {
            return $this->extractIndirectOperand($token, $validAddressModes);
        }

        $registerOperand = $this->parseRegister($token);

        if ($registerOperand->type === OperandType::Register && in_array(AddressModes::Register->name, array_map(fn($mode) => $mode->name, $validAddressModes))) {
            return $registerOperand;
        }

        $this->errorLog("Invalid destination operand: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    private function extractIndirectOperand(string $token, array $validAddressModes): Operand
    {
            $innerToken = trim($token, '[]');

            if (($immediateOperand = $this->parseImmediateValue($innerToken))->type === OperandType::Immediate) {
                $immediateOperand->type = OperandType::MemoryIndirect; // Update type to ImmediateAddress for clarity
                return $immediateOperand;
            }

            if ($this->validRegister($innerToken)) {
                $registerOperand = $this->parseRegister($innerToken);
                
                if ($registerOperand->value !== 0 && in_array(OperandType::RegisterIndirect->name, array_map(fn($mode) => $mode->name, $validAddressModes))) {
                    return new Operand(OperandType::RegisterIndirect, $registerOperand->value);

                }
            }

            if (is_string($innerToken)) {
                // Check if the token is a defined label
                if (array_find($this->results->labels, function ($label) use ($innerToken) {
                    return $label->value === $innerToken;
                })) {
                    return new Operand(OperandType::LabelIndirect, $innerToken);
                }

                // If it's not a defined label, treat it as text for now (could be a forward reference)
                return new Operand(OperandType::Text, $token);
            }

            $this->errorLog("Invalid indirect operand: {$innerToken}\n");
            return new Operand(OperandType::Unknown, 0);
    }

    private function parseSourceOperand(string $token, array $validAddressModes): Operand
    {
        $this->debugLog("Parsing source operand: '{$token}'\n");

        // Check for register indirect addressing (e.g., [Ax])
        if (str_starts_with($token, '[') && str_ends_with($token, ']')) {
            return $this->extractIndirectOperand($token, $validAddressModes);
        }

        // Check for an immediate ('#') operand
        if (str_starts_with($token, '#')) {
            $token = substr($token, 1);
            $immediateOperand = $this->parseImmediateValue($token);

            $this->debugLog("Parsed immediate operand: {$immediateOperand}\n");
            $this->debugLog("Valid address modes for this instruction: " . implode(', ', array_map(fn($mode) => $mode->name, $validAddressModes)) . "\n");

            if ($immediateOperand->type !== OperandType::Unknown && in_array(OperandType::Immediate->name, array_map(fn($mode) => $mode->name, $validAddressModes))) {
                return new Operand(OperandType::Immediate, $immediateOperand->value);
            }

            $this->errorLog("Invalid immediate operand: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        if (($immediateOperand = $this->parseImmediateValue($token))->type === OperandType::Immediate) {
            return $immediateOperand;
        }

        // Otherwise, treat it as a regular register
        return $this->parseRegister($token);
    }

    private function parseIndexedRegisterOperand(string $token): Operand|array
    {
        // Check for indexed register addressing (e.g., [Ax + Ix])
        if (str_starts_with($token, '[') && str_contains($token, '+') && str_ends_with($token, ']')) {
            $innerToken = trim($token, '[]');

            [$regPart, $offsetPart] = array_map('trim', explode('+', $innerToken));

            $registerOperand = $this->parseRegister($regPart);
            $offsetOperand = $this->validateIndexRegisterOperand($offsetPart);

            if ($registerOperand->type === OperandType::Register && $offsetOperand->type === OperandType::Register) {
                return [
                    new Operand(OperandType::RegisterIndirect, $regPart), 
                    new Operand(OperandType::Register, $offsetPart)
                ];
            }

            $this->errorLog("Invalid indexed register operand: {$token}\n");
            return new Operand(OperandType::Unknown, 0);
        }

        $this->errorLog("Invalid indexed register operand format: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    private function validateIndexRegisterOperand(string $token): Operand
    {
        if (str_starts_with($token, 'Ix')) {
            return new Operand(OperandType::Register, $token);
        }

        $this->errorLog("Invalid index register operand: {$token}\n");
        return new Operand(OperandType::Unknown, 0);
    }

    // Handler methods for specific instructions with complex operand parsing

    private function handleJmp(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 2) {
            $this->errorLog("JMP instructions requires exactly one operand.\n");
            return;
        }

        $operand = $this->parseImmediateValue($tokens[1]);

        if ($operand->type !== OperandType::Immediate && $operand->type !== OperandType::Label) {
            if ($operand->type !== OperandType::Text) {
                // $this->errorLog("Warning: The JMP instruction operand '{$operand->value}' is not yet a defined label.\n");
                $this->errorLog("JMP instructions require an immediate value or resolvable label as the operand.\n");
                return;
            }
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$operand], OpCode::OPCODE_SIZE_TWO);
    }

    private function handleLoad(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->errorLog("LOAD instructions require exactly two operands.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseDestinationOperand($token, $opcode->sreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("LOAD instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (can be a register, immediate value, or memory reference)
        $srcOperand = $this->parseSourceOperand($tokens[2], $opcode->sreg);

        if (!in_array($srcOperand->type, [OperandType::Register, OperandType::Immediate, OperandType::MemoryIndirect, OperandType::RegisterIndirect])) {
            if (!$srcOperand->type === OperandType::Label) {
                // Special case: Referencing a Label.
                $this->errorLog("LOAD instruction source operand must be a register, immediate value, or memory reference.\n");
                return;
            }
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], \in_array($srcOperand->type, [OperandType::Register, OperandType::RegisterIndirect]) ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO);
    }

    private function handleLoadIndexed(OpCode $opcode, array $tokens): void
    {
        $this->debugLog("Handling LOADI instruction with tokens: " . implode(' ', $tokens) . "\n");

        if (count($tokens) < 3) {
            $this->errorLog("LOADI instructions require at least three operands. " . count($tokens) . " provided.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseRegister($token);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("LOADI instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (must be an indexed register operand)

        $srcOperand = $this->parseIndexedRegisterOperand(implode(' ', array_slice($tokens, 2))); // Pass the original token with comma for accurate error messages

        if (is_array($srcOperand)) {
            $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, ...$srcOperand], OpCode::OPCODE_SIZE_ONE);
        } else {
            $this->errorLog("LOADI instruction source operand must be an indexed register operand.\n");
            return;
        }
    }

    private function handleStore(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->errorLog("STORE instructions require exactly two operands.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token

        // Parse the destination operand (must be a memory reference)
        $destOperand = $this->parseDestinationOperand($token, $opcode->dreg);

        if ($destOperand->type !== OperandType::MemoryIndirect) {
            $this->errorLog("STORE instruction destination operand must be a memory reference.\n");
            return;
        }

        // Parse the source operand (must be a register)
        $srcOperand = $this->parseSourceOperand($tokens[2], $opcode->sreg);

        if (!in_array($srcOperand->type, [OperandType::Register])) {
            $this->errorLog("STORE instruction source operand must be a register.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], OpCode::OPCODE_SIZE_TWO);
    }

    private function handleSwap(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->errorLog("SWAP instructions require exactly two operands.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token


        // Parse the destination operand (must be a memory reference)
        $destOperand = $this->parseDestinationOperand($token, $opcode->dreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("SWAP instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (must be a register)
        $srcOperand = $this->parseSourceOperand($tokens[2], $opcode->sreg);

        if (!in_array($srcOperand->type, [OperandType::Register])) {
            $this->errorLog("SWAP instruction source operand must be a register.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], OpCode::OPCODE_SIZE_ONE);
    }

    private function handleInc(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 2) {
            $this->errorLog("INC instructions require exactly one operand.\n");
            return;
        }

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseDestinationOperand($tokens[1], $opcode->dreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("INC instruction destination operand must be a register.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand], OpCode::OPCODE_SIZE_ONE);
    }

    private function handleDec(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 2) {
            $this->errorLog("DEC instructions require exactly one operand.\n");
            return;
        }

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseDestinationOperand($tokens[1], $opcode->dreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("DEC instruction destination operand must be a register.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand], OpCode::OPCODE_SIZE_ONE);
    }

    private function handleAdd(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->errorLog("ADD instructions require exactly two operands.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseDestinationOperand($token, $opcode->dreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("ADD instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (can be a register or immediate value)
        $srcOperand = $this->parseSourceOperand($tokens[2], $opcode->sreg);

        if (!in_array($srcOperand->type, [OperandType::Register, OperandType::Immediate])) {
            $this->errorLog("ADD instruction source operand must be a register or immediate value.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], $srcOperand->type === OperandType::Register ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO);
    }

    private function handleSub(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 3) {
            $this->errorLog("SUB instructions require exactly two operands.\n");
            return;
        }

        if (!str_ends_with($tokens[1], ',')) {
            $this->errorLog("A comma must follow the destination operand '{$tokens[1]}'.\n");
            return;
        }

        $token = str_replace(',', '', $tokens[1]); // Remove any trailing commas from the token

        // Parse the destination operand (must be a register)
        $destOperand = $this->parseDestinationOperand($token, $opcode->dreg);

        if ($destOperand->type !== OperandType::Register) {
            $this->errorLog("SUB instruction destination operand must be a register.\n");
            return;
        }

        // Parse the source operand (can be a register or immediate value)
        $srcOperand = $this->parseSourceOperand($tokens[2], $opcode->sreg);

        if (!in_array($srcOperand->type, [OperandType::Register, OperandType::Immediate])) {
            $this->errorLog("SUB instruction source operand must be a register or immediate value.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [$destOperand, $srcOperand], $srcOperand->type === OperandType::Register ? OpCode::OPCODE_SIZE_ONE : OpCode::OPCODE_SIZE_TWO);
    }

    private function handleHalt(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) != 1) {
            $this->errorLog("HALT instructions require no operands.\n");
            return;
        }

        $this->results->instructions[] = new Instruction($opcode, InstructionType::INSTRUCTION, [], OpCode::OPCODE_SIZE_ONE);
    }

    private function handleIncludeDirective(Directives $directive, array $operands): void
    {
        if (count($operands) != 1) {
            $this->errorLog(".include directives require one operand.\n");
            return;
        }
        
        if (!file_exists($operands[0])) {
            $this->errorLog("File not found.\n");
            return;
        }

        $filename = $operands[0];

        $this->debugLog("Include file ({$filename}) located.\n");

        $fileContents = file_get_contents($filename);

        if (!$fileContents) {
            $this->errorLog("Unable to retrieve file contents for .include directive.\n");
            return;
        }
        
        $lines = explode("\n", $fileContents);
        $lineCount = count($lines);
        $this->debugLog("Merging included file of length {$lineCount} into program at line #{$this->currentLine}.\n");

        \array_splice($this->lines, $this->currentLine + 1, 0, $lines);

        $this->debugLog("Imported file ({$filename}) into program at line #{$this->currentLine}.\n");

        $this->lineCount += $lineCount;

    }

    private function handleOriginDirective(Directives $directive, array $operands): void
    {
        if (count($operands) != 1) {
            $this->errorLog("The .origin directive requires one operand.");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands));

        $instruction->address = $instruction->operands[0]->value;

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->lines[$this->currentLine - 1];
    }

    private function handleCodeDirective(Directives $directive, array $operands): void
    {
        if (count($operands) > 1) {
            $this->errorLog("The .code directive cannot support more than one operand.");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands));

        if (\key_exists(0, $operands)) {
            $instruction->address = $instruction->operands[0]->value;
        }

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->lines[$this->currentLine - 1];
    }

    private function handleEndDirective(Directives $directive, array $operands): void
    {
        if (count($operands) > 0) {
            $this->errorLog("The .end directive stands alone without operands.");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands));

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->lines[$this->currentLine - 1];
    }

    private function handleDataDirective(Directives $directive, array $operands): void
    {
        // Consume additional lines until the .code directive is reached.
        // These lines are for static data defined and stored in a block of contiguous memory outside of the code segment.

        // The format is as follows:
        //      - Label
        //      - Size (i.e. DW, DB)
        //      - Multiple data elements.
        // This pattern can repeat.

        if (count($operands) != 1) {
            $this->errorLog("The .data directive requires one operand.");
            return;
        }

        $instruction = new Instruction(new OpCode($directive->value), InstructionType::DIRECTIVE, array_map([$this, 'parseImmediateValue'], $operands));

        $instruction->address = $instruction->operands[0]->value;

        $this->results->instructions[] = $instruction;
        $this->results->directives[] = $this->lines[$this->currentLine - 1];

        $this->dataState = true;
    }
}