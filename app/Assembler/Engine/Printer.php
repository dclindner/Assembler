<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

/**
 * Printer Class
 * This class will printout the resolved and encoded instructions to the standard output.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Printer
{
    public function __construct(private ParseResults $results, private bool $debug)
    {
        $this->results->state = "Printing";
    }

    public function print(): void
    {
        echo "\n----------------\n";
        echo "Assembler Output\n";
        echo "----------------\n";

        foreach($this->results->instructions as $instruction) {
            if ($instruction->type === InstructionType::DIRECTIVE) {
                
                if ($instruction->opcode->mnemonic === '.origin') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".origin 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
                    continue;
                }
                
                if ($instruction->opcode->mnemonic === '.data') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".data 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo "{$instruction->operands[0]->value}:\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.code') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    if (key_exists(0, $instruction->operands)) {
                        echo ".code 0x" . sprintf('%04x', $instruction->address) . "\n";
                        continue;
                    }

                    echo ".code\n";
                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                    echo ".end 0x" . sprintf('%04x', $instruction->address) . "\n";
                    continue;
                }
            }

            if ($instruction->type === InstructionType::INSTRUCTION) {
                echo "0x" . sprintf('%04x', $instruction->address) . ":      ";
                
                echo '0x' . sprintf("%04x", $instruction->encoding[0]);
                if (array_key_exists(1, $instruction->encoding)) {
                    echo ' 0x' . sprintf("%04x", $instruction->encoding[1]);
                } else {
                    echo '       ';
                }

                echo "    {$instruction->opcode->mnemonic} ";

                $nextOperandIndex = 0;

                if (array_key_exists($nextOperandIndex, $instruction->operands)) {
                    switch ($instruction->operands[$nextOperandIndex]->type) {
                        case OperandType::Register:
                            echo $instruction->operands[$nextOperandIndex]->value;
                            $nextOperandIndex = 1;
                            break;
                        
                        case OperandType::Immediate:
                            echo "#0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value);
                            $nextOperandIndex = 1;
                            break;

                        case OperandType::MemoryDirect:
                            echo "[0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value) ."]";
                            $nextOperandIndex = 1;
                            break;

                        case OperandType::RegisterIndirect:
                            if (count($instruction->operands) === 3) {
                                echo "[" . $instruction->operands[$nextOperandIndex]->value 
                                    . ' + ' . $instruction->operands[$nextOperandIndex + 1]->value."]";
                                $nextOperandIndex = 2;
                            } else {
                                echo "[" . $instruction->operands[$nextOperandIndex]->value ."]";
                                $nextOperandIndex = 1;
                            }
                            break;
                    }
                }
                    
                if (array_key_exists($nextOperandIndex, $instruction->operands)) {
                    if ($instruction->operands[$nextOperandIndex]->type === OperandType::Register) {
                        echo ", " . $instruction->operands[$nextOperandIndex]->value;
                    }

                    if ($instruction->operands[$nextOperandIndex]->type === OperandType::MemoryDirect) {
                        echo ", [0x" . sprintf("%04x", $instruction->operands[$nextOperandIndex]->value) . "]";
                    }

                    if ($instruction->operands[$nextOperandIndex]->type === OperandType::RegisterIndirect) {
                        echo ", [" . $instruction->operands[$nextOperandIndex]->value;

                        if (array_key_exists(2, $instruction->operands)) {
                            // Indexed Indirect
                            echo " + " . $instruction->operands[2]->value . "]";
                        } else {
                            echo "]";
                        }
                    }

                    if ($instruction->operands[1]->type === OperandType::Immediate) {
                        echo ", #0x" . sprintf("%04x", $instruction->operands[1]->value);
                    }
                }

                echo "\n";
            }

            if ($instruction->type === InstructionType::DATA) {
                echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
                echo "{$instruction->operands[0]->value}:\n";

                $data = array_slice($instruction->operands, 1);
                echo "0x" . sprintf('%04x', $instruction->address) . ":     ";
                foreach($data as $value) {
                    echo " 0x" . sprintf("%04x", $value->value);
                }
                echo "\n";
            }
        }

        echo "----------------\n";
    }
}