<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Config;
use App\Assembler\Types\Instruction;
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
    private LabelHandler $labelHandler;

    public function __construct(private ParseResults $results, private Config $config)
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
        \ob_start();

        echo "------------------------\n";
        echo "Assembler Output Listing\n";
        echo "------------------------\n";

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

        echo "------------------------\n";

        $listing = \ob_get_clean();

        // Save this listing to the output directory.
        file_put_contents($this->config->workingDirectory . DIRECTORY_SEPARATOR . $this->config->outputFileName . ".lst", $listing);
        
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
            if ($instruction->operands[0]->isLabel()) {
                echo ".define " . $instruction->operands[0]->value->name . " = ";
            }
            echo "0x" . sprintf('%04x', $instruction->operands[1]->value) . "\n";
            return;
        }

        if($instruction->opcode->mnemonic === '.label') {
            $this->printAddress($instruction);
            if ($instruction->operands[0]->isLabel()) {
                $label = $instruction->operands[0]->value;
                echo $label->name . ($this->labelHandler->isGlobalLabel($label->name) ? "::\t(Global Label)" : ":") . "\n";
            }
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
        if ($instruction->operands[0]->isLabel()) {
            echo "{$instruction->operands[0]->value->name}: ";
        }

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
            
            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isRegister()) {
                echo $operand->value;
                $nextOperandIndex += 1;
                continue;
            }

            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isLabelIndirect()) {
                echo "[0x" . sprintf('%04x', $operand->value->value) ."]";
                echo " (" . $operand->value->name . ")";
                $nextOperandIndex += 1;
                continue;
            }

            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isLabel()) {
                echo "#0x" . sprintf('%04x', $operand->value->value);
                echo " (" . $operand->value->name . ")";
                $nextOperandIndex += 1;
                continue;
            }

            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isImmediate()) {
                echo "#0x" . sprintf('%04x', $operand->value);
                $nextOperandIndex += 1;
                continue;
            }

            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isMemoryDirect()) {
                echo "[0x" . sprintf('%04x', $operand->value) ."]";
                $nextOperandIndex += 1;
                continue;
            }
            
            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isRegisterIndirect()) {
                if (count($instruction->operands) === 3) {
                    echo "[" . $operand->value . ' + ' . $instruction->operands[$nextOperandIndex + 1]->value . "]";
                    $nextOperandIndex += 2;
                } else {
                    echo "[" . $operand->value . "]";
                    $nextOperandIndex += 1;
                }
                continue;
            }

            echo "Unknown Operand Type: {$operand->type->name}";
            $nextOperandIndex += 1;
        }
    }
}