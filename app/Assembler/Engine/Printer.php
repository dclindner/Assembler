<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\LabelType;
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
    private LabelHandler $labelHandler;

    public function __construct(private ParseResults $results, private bool $debug)
    {
        $this->results->state = "Printing";
        $this->labelHandler = new LabelHandler($this->results->labels);
    }

    /**
     * Handle Printing of Assembled Code
     *
     * @return void
     */
    public function print(): void
    {
        echo "\n----------------\n";
        echo "Assembler Output\n";
        echo "----------------\n";

        foreach($this->results->instructions as $instruction) {
            switch ($instruction->type) {
                case InstructionType::DIRECTIVE:
                    $this->handleDirective($instruction);
                    break;

                case InstructionType::INSTRUCTION:
                    $this->handleInstruction($instruction);
                    break;

                case InstructionType::DATA:
                    $this->handleData($instruction);
                    break;
            }
        }

        echo "----------------\n";
    }

    /**
     * Handle Printing of All General Directives.
     *
     * @param Instruction $instruction
     * @return void
     */
    private function handleDirective(Instruction $instruction): void
    {
        if ($instruction->opcode->mnemonic === '.origin') {
            $this->printAddress($instruction);
            echo ".origin 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
            return;
        }
        
        if ($instruction->opcode->mnemonic === '.data') {
            $this->printAddress($instruction);
            echo ".data 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
            return;
        }
        
        if ($instruction->opcode->mnemonic === '.rodata') {
            $this->printAddress($instruction);
            echo ".rodata 0x" . sprintf('%04x', $instruction->operands[0]->value) . "\n";
            return;
        }

        if($instruction->opcode->mnemonic === '.define') {
            $this->printBlankAddress();
            echo ".define " . $instruction->operands[0]->value . " = ";
            echo "0x" . sprintf('%04x', $instruction->operands[1]->value) . "\n";
            return;
        }

        if($instruction->opcode->mnemonic === '.label') {
            $this->printAddress($instruction);
            $label = $this->labelHandler->findResolvableLableByString($instruction->operands[0]->value);
            if ($label) {
                echo $label->value . ($label->type === LabelType::Global ? "::" : ":") . "\n";
                return;
            }

            echo "{$instruction->operands[0]->value}:\n";
            return;
        }

        if($instruction->opcode->mnemonic === '.code') {
            $this->printAddress($instruction);
            if (key_exists(0, $instruction->operands)) {
                echo ".code 0x" . sprintf('%04x', $instruction->address) . "\n";
                return;
            }

            echo ".code\n";
            return;
        }

        if($instruction->opcode->mnemonic === '.end') {
            $this->printAddress($instruction);
            echo ".end 0x" . sprintf('%04x', $instruction->address) . "\n";
            return;
        }
    }

    /**
     * Handle Printing of Data Definitions within a Data Block
     *
     * @param Instruction $instruction
     * @return void
     */
    private function handleData(Instruction $instruction): void
    {
        $this->printAddress($instruction);
        echo "{$instruction->operands[0]->value}: ";

        $data = array_slice($instruction->operands, 1);

        $numData = count($data);

        foreach($data as $index => $value) {
            if ($value->type === OperandType::DataWord) {
                echo "0x" . sprintf("%04x", $value->value);
            } elseif ($value->type === OperandType::DataString) {
                echo "'" . $value->value . "'";
            } elseif ($value->type === OperandType::DataByte) {
                echo "0x" . sprintf("%02x", $value->value);
            }
            if ($index < ($numData - 1)) {
                echo ", ";
            }
        }

        echo "\n";
    }

    /**
     * Handle Printing Assembly Instructions with Operands
     *
     * @param Instruction $instruction
     * @return void
     */
    private function handleInstruction(Instruction $instruction): void
    {
        $this->printAddress6($instruction);
        echo '0x' . sprintf("%04x", $instruction->encoding[0]);

        if (array_key_exists(1, $instruction->encoding)) {
            echo ' 0x' . sprintf("%04x", $instruction->encoding[1]);
        } else {
            echo '       ';
        }

        echo "    {$instruction->opcode->mnemonic} ";

        $this->printOperands($instruction);

        echo "\n";
    }

    /**
     * Print Leading Address Location
     *
     * @param Instruction $instruction
     * @return void
     */
    private function printAddress(Instruction $instruction): void
    {
        echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
    }

    /**
     * Print Leading Address Location
     *
     * @return void
     */
    private function printBlankAddress(): void
    {
        echo "           ";
    }

    /**
     * Print Leading Space for General Directives.
     *
     * @param Instruction $instruction
     * @return void
     */
    private function printAddress6(Instruction $instruction): void
    {
        echo "0x" . sprintf('%04x', $instruction->address) . ":      ";
    }

    /**
     * Handle Printing of All Operands with coded Instructions.
     *
     * @param Instruction $instruction
     * @return void
     */
    private function printOperands(Instruction $instruction): void
    {
        $nextOperandIndex = 0;

        while (array_key_exists($nextOperandIndex, $instruction->operands)) {
            if ($nextOperandIndex > 0) {
                echo ', ';
            }

            switch ($instruction->operands[$nextOperandIndex]->type) {
                case OperandType::Register:
                    echo $instruction->operands[$nextOperandIndex]->value;
                    $nextOperandIndex += 1;
                    break;
                
                case OperandType::Immediate:
                    echo "#0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value);
                    $nextOperandIndex += 1;
                    break;
                
                case OperandType::Label:
                    echo "#0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value->address);

                    $label = $this->findLabelByAddress($instruction->operands[$nextOperandIndex]->value->address);

                    if ($label) {
                        echo " (" . $label . ")";
                    }

                    $nextOperandIndex += 1;
                    break;

                case OperandType::MemoryDirect:
                    echo "[0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value) ."]";
                    $nextOperandIndex += 1;
                    break;

                case OperandType::LabelIndirect:
                    echo "[0x" . sprintf('%04x', $instruction->operands[$nextOperandIndex]->value) ."]";

                    $label = $this->findLabelByAddress($instruction->operands[$nextOperandIndex]->value);

                    if ($label) {
                        echo " (" . $label . ")";
                    }

                    $nextOperandIndex += 1;
                    break;

                case OperandType::RegisterIndirect:
                    if (count($instruction->operands) === 3) {
                        echo "[" . $instruction->operands[$nextOperandIndex]->value 
                            . ' + ' . $instruction->operands[$nextOperandIndex + 1]->value."]";
                        $nextOperandIndex += 2;
                    } else {
                        echo "[" . $instruction->operands[$nextOperandIndex]->value ."]";
                        $nextOperandIndex += 1;
                    }
                    break;
                default:
                    echo "Unknown Operand Type: {$instruction->operands[$nextOperandIndex]->type->name}";
                    $nextOperandIndex += 1;
                    break;
            }
        }
    }

    /**
     * Find a Previously Defined Label
     *
     * @param int $address
     * @return string
     */
    private function findLabelByAddress(int $address): ?string
    {
        return array_find($this->results->labels,
            function ($item) use ($address) {
                return $item->address === $address;
            }
        )?->value;
    }
}