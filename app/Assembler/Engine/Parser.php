<?php

namespace App\Assembler\Engine;

use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Types\Directives;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

class Parser implements ParserCommands
{
    private string $currentToken;

    private int $currentLine;

    private array $lines;

    private int $lineCount;

    public ParseResults $results;

    public function __construct()
    {
        $this->currentToken = '';
        $this->currentLine = 1;
        $this->lines = [];
        $this->lineCount = 0;
        $this->results = new ParseResults();
    }

    public function parse(string $fileContents): void
    {
        echo "Processing file:\n";

        $this->getLines($fileContents);

        while ($this->currentLine < $this->lineCount + 1) {

            if ($this->skip()) {
                continue;
            }

            // Check for Directives
            if ($this->processDirectives()) {
                continue;
            }

            // Check for Labels
            if ($this->processLabels()) {
                continue;
            }
                        
            echo "Line {$this->currentLine}: {$this->lines[$this->currentLine - 1]}\n";

            $this->parseInstruction($this->lines[$this->currentLine - 1]);
            $this->currentLine++;
        }

        echo "Parsing complete.\n";
        echo $this->results;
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
            echo "Label found: {$this->lines[$this->currentLine - 1]}\n";
            $label = rtrim($this->lines[$this->currentLine - 1], ':');

            if (!empty($label)) {
                $this->currentToken = new Instruction(new OpCode(Directives::LABEL->value), [new Operand(OperandType::Label, $label)]);
                $this->results->instructions[] = $this->currentToken;

                $this->results->labels[] = $label;
            }

            $this->currentLine++;
            return true;
        }

        return false;
    }

    private function processDirectives(): bool
    {
        if (str_starts_with($this->lines[$this->currentLine - 1], '.')) {

            // Handle Directives
            
            $directive = Directives::tryFrom(explode(' ', $this->lines[$this->currentLine - 1])[0]);

            if (!$directive) {
                echo "Error: Unknown directive found: {$this->lines[$this->currentLine - 1]}\n";
                $this->currentLine++;
                return true;
            }

            echo "Directive found: {$this->lines[$this->currentLine - 1]}\n";

            $operands = array_slice(explode(' ', $this->lines[$this->currentLine - 1]), 1);

            $this->results->instructions[] = new Instruction(new OpCode($directive->value), array_map([$this, 'parseImmediateValue'], $operands));

            $this->results->directives[] = $this->lines[$this->currentLine - 1];
            $this->currentLine++;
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
            $this->currentLine++;
            return true;
        }

        // Skip Comments
        if (str_starts_with($this->lines[$this->currentLine - 1], '//')) {
            $this->currentLine++;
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
                    echo "Error: Unclosed multiline comment.\n";
                    return true;
                }
                $this->currentLine++;
            }
            $this->currentLine++;
            return true;
        }

        return false;
    }

    private function parseInstruction(string $line): void
    {
        echo "Parsing instruction: {$line}\n";

        $tokens = explode(' ', $line);

        $opcode = OpCode::fromMnemonic($tokens[0]);

        if (!$opcode) {
            echo "Error: Unknown instruction found: {$tokens[0]}\n";
            return;
        }

        if ($opcode->handler) {
            $handlerMethod = $opcode->handler;

            if (method_exists($this, $handlerMethod)) {
                $this->$handlerMethod($opcode, $tokens);
                return;
            } else {
                echo "Error: Handler method {$handlerMethod} not implemented for instruction {$opcode->mnemonic}\n";
                return;
            }
        }   

        $this->results->instructions[] = new Instruction($opcode, []);
    }

    private function parseImmediateValue(string $token): Operand
    {
        if (str_starts_with($token, '0x')) {
            return new Operand(OperandType::Immediate, hexdec($token));
        } elseif (str_starts_with($token, '0b')) {
            return new Operand(OperandType::Immediate, bindec($token));
        } elseif (is_numeric($token)) {
            return new Operand(OperandType::Immediate, $token);
        } elseif (is_string($token)) {
            if (in_array($token, $this->results->labels)) {
                return new Operand(OperandType::Label, $token);
            }

            return new Operand(OperandType::Text, $token);
        }
        
        echo "Error: Invalid immediate value: {$token}\n";
        return new Operand(OperandType::Immediate, 0);
    }

    private function handleJmp(OpCode $opcode, array $tokens): void
    {
        echo "Handling JMP instruction with tokens: " . implode(', ', $tokens) . "\n";
        if (count($tokens) != 2) {
            echo "Error: JMP instruction requires exactly one operand.\n";
            return;
        }

        $operand = $this->parseImmediateValue($tokens[1]);

        if ($operand->type !== OperandType::Immediate && $operand->type !== OperandType::Label) {
            if ($operand->type === OperandType::Text) {
                echo "Warning: JMP instruction operand '{$operand->value}' is not yet a defined label.\n";
            } else {
                echo "Error: JMP instruction requires an immediate value or label as operand.\n";
                return;
            }
        }

        $this->results->instructions[] = new Instruction($opcode, [$operand]);
    }   
}