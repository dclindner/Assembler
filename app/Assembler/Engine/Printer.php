<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\ParseResults;
use App\Interpreter\Types\Expression;

/**
 * Printer Class
 * 
 * This class will printout the resolved and encoded instructions and
 * store results to a *.lst file.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Printer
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

        echo ";------------------------------------------------------------------------------\n";
        echo "; Assembler Result Listing\n";
        echo "; File: " . $this->results->outputFileName . ".asm\n";
        echo "; Date: " . date("F d, Y H:i:s") . " UTC\n";
        echo ";------------------------------------------------------------------------------\n";

        foreach($this->results->instructions as $instruction) {
            if ($instruction->isDirective()) {
                $this->handleDirective($instruction);
            } elseif ($instruction->isInstruction()) {
                $this->handleInstruction($instruction);
            }
        }

        echo "\n;------------------------------------------------------------------------------\n";
        echo "; .section .rodata\n";
        echo ";------------------------------------------------------------------------------\n";

        foreach($this->results->data as $data) {
            if ($data->isData()) {
                $this->handleData($data);
            }
        }

        echo "\n;------------------------------------------------------------------------------\n";
        echo "; Import Files\n";
        echo ";------------------------------------------------------------------------------\n";
        
        foreach ($this->results->imports as $localId => $import) {
            echo "  " . $import . " (Local Id: " . $localId . ")\n";
        }

        echo "\n;------------------------------------------------------------------------------\n";
        echo "; Symbol Table\n";
        echo ";------------------------------------------------------------------------------\n";

        $flatArray = [];
        foreach ($this->results->labels as $type => $scopeIdArray) {
            if ($type !== LabelType::Local->value) continue;

            foreach ($scopeIdArray as $labels) {
                foreach ($labels as $label) {
                    $flatArray[] = $label;
                }
            }
        }

        usort($flatArray, fn($a, $b) => $a->name <=> $b->name);
        
        echo "; Name:                           Type:       Value:      Local Id:\n";
        echo ";------------------------------------------------------------------------------\n";
        // echo "-----------------------------   ---------   ---------   ---------\n";

        foreach ($flatArray as $label) {
            echo sprintf("  %-32s%-12s%-12s%-2s", $label->name, $label->type->name, sprintf("0x%04x", $label->value), $label->localId) . "\n";
        }

        echo ";------------------------------------------------------------------------------\n";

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
        if ($instruction->opcode === Directive::ORIGIN) {
            $this->printAddress($instruction);
            echo '.origin ';
            
            if ($instruction->operands[0]->isNumber()) {
                echo sprintf('0x%04x', $instruction->operands[0]->value);
            }

            echo "\n";

            return;
        }

        if ($instruction->opcode === Directive::RODATA) {
            $this->printAddress($instruction);
            echo ".rodata ";
            
            if (\count($instruction->operands) > 0 && $instruction->operands[0]->isNumber()) { 
                echo sprintf('0x%04x', $instruction->operands[0]->value);
             } else {
                echo 'auto';
            }

            echo "\n";

            return;
        }

        // if($instruction->opcode === Directive::DEFINE) {
        //     $this->printBlankAddress();
        //     if ($instruction->operands[0]->isLabel()) {
        //         echo ".define " . $instruction->operands[0]->value->name;

        //         if ($instruction->operands[0]->value->type !== LabelType::Local) {
        //             echo " => .extern\n";
        //             return;
        //         }
        //     }

        //     echo " = ";
            
        //     if ($instruction->operands[1]->isNumber()) {
        //         echo "0x" . sprintf('%04x', $instruction->operands[1]->value);
        //     } elseif ($instruction->operands[1]->isExpression()) {
        //         echo $this->printExpression($instruction->operands[1]->value);
        //     }

        //     echo "\n";

        //     return;
        // }

        if($instruction->opcode === Directive::LABEL) {
            $this->printAddress($instruction);
            if ($instruction->operands[0]->isLabel()) {
                $label = $instruction->operands[0]->value;
                echo $label->name . ($this->labelHandler->isGlobalLabel($label->name) ? "::  (Global Label)" : ":") . "\n";
            }

            return;
        }

        if($instruction->opcode === Directive::CODE) {
            $this->printAddress($instruction);
            if (key_exists(0, $instruction->operands)) {
                echo ".code 0x" . sprintf('%04x', $instruction->address) . "\n";
                return;
            }

            echo ".code\n";

            return;
        }

        if($instruction->opcode === Directive::END) {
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
        if ($instruction->operands[0]->isDataLabel()) {
            echo "{$instruction->operands[0]->value->name}: ";
        }

        $data = array_slice($instruction->operands, 1);

        $numData = count($data);

        foreach($data as $index => $value) {
            if ($value->isDataWord()) {
                echo "0x" . sprintf("%04x", $value->value);
            } elseif ($value->isDataString()) {
                echo "'" . $value->value . "'";
            } elseif ($value->isDataByte()) {
                echo "0x" . sprintf("%02x", $value->value);
            } elseif ($value->isExpression()) {
                echo $this->printExpression($value->value);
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

        if ($instruction->isInstruction()) {
            echo "    {$instruction->opcode->mnemonic} ";
            $this->printOperands($instruction);
            echo "\n";
        }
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

    // /**
    //  * Print Leading Address Location
    //  *
    //  * @return void
    //  */
    // private function printBlankAddress(): void
    // {
    //     echo "           ";
    // }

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
     * Print Expression
     *
     * @param Expression $expression
     * @return string
     */
    private function printExpression(Expression $expression): string
    {
        return $expression . " {" . 
            (is_null($expression->value) 
                ? "null" 
                : sprintf("0x%04x", $expression->value)) . 
            "}";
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

            if ($operand->isRegister2Register() && $operand->isRegister()) {
                echo $operand->value->value;
                $nextOperandIndex += 1;
                continue;
            }

            if ($operand->isImmediate()) {
                if ($operand->isNumber()) {
                    echo "#0x" . sprintf('%04x', $operand->value);
                } elseif ($operand->isLabel()) {
                    echo "#0x" . sprintf('%04x', $operand->value->value);
                    echo " (" . $operand->value->name . ")";
                } elseif ($operand->isExpression()) {
                    echo $this->printExpression($operand->value);
                }

                $nextOperandIndex += 1;
                continue;
            }

            if ($operand->isMemoryDirect()) {
                if ($operand->isNumber()) {
                    echo "[0x" . sprintf('%04x', $operand->value) . "]";
                } elseif ($operand->isLabel()) {
                    echo "[0x" . sprintf('%04x', $operand->value->value) . "]";
                    echo " (" . $operand->value->name . ")";
                } elseif ($operand->isExpression()) {
                    echo "[" . $this->printExpression($operand->value) . "]";
                }
                $nextOperandIndex += 1;
                continue;
            }

            if ($operand->isRegisterIndirect() && $operand->isRegister()) {
                if (count($instruction->operands) === 3) {
                    echo "[" . $operand->value->value . ' + ';
                    if ($instruction->operands[$nextOperandIndex + 1]->isRegister()) {
                        echo $instruction->operands[$nextOperandIndex + 1]->value->value . "]";
                    }
                    $nextOperandIndex += 2;
                } else {
                    echo "[" . $operand->value->value . "]";
                    $nextOperandIndex += 1;
                }
                continue;
            }

            echo "Unknown Operand Type: {$operand->type->name}";
            $nextOperandIndex += 1;
        }
    }
}