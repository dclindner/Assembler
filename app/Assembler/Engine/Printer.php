<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;

class Printer
{
    public function __construct(private ParseResults $results, private bool $debug)
    {
    }

    public function print(): void
    {
        foreach($this->results->instructions as $instruction) {
            if ($instruction->type === InstructionType::DIRECTIVE) {
                
                if ($instruction->opcode->mnemonic === '.origin') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".origin 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo "{$instruction->operands[0]->value}:\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.code') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".code 0x" . sprintf('%04x', $instruction->address) . "\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".end 0x" . sprintf('%04x', $instruction->address) . "\n";
                    continue;
                }
            }

            if ($instruction->type === InstructionType::INSTRUCTION) {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo "    {$instruction->opcode->mnemonic}\n";
            }
        }
    }
}