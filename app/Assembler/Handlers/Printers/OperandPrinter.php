<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

use App\Assembler\Types\Instruction;

/**
 * Operand Printer
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class OperandPrinter
{
    /**
     * Handle Printing of All Operands with coded Instructions.
     *
     * @param Instruction $instruction
     * @return void
     */
    public static function handle(Instruction $instruction): void
    {
        $nextOperandIndex = 0;

        while (array_key_exists($nextOperandIndex, $instruction->operands)) {
            if ($nextOperandIndex > 0) {
                echo ', ';
            }

            $operand = $instruction->operands[$nextOperandIndex];

            if ($operand->isRegister()) {
                if ($operand->isRegister2Register()) {
                    echo $operand->value->value;
                    $nextOperandIndex += 1;
                    continue;
                }

                if ($operand->isRegisterIndirect()) {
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
            }

            if ($operand->isImmediate()) {
                if ($operand->isNumber()) {
                    echo "#" . PrinterUtility::printWord($operand->value);
                } elseif ($operand->isLabel()) {
                    echo "#" . PrinterUtility::printWord($operand->value->value);
                    echo " (" . $operand->value->name . ")";
                } elseif ($operand->isExpression()) {
                    echo PrinterUtility::printExpression($operand->value);
                }

                $nextOperandIndex += 1;
                continue;
            }

            if ($operand->isMemoryDirect()) {
                if ($operand->isNumber()) {
                    echo "[" . PrinterUtility::printWord($operand->value) . "]";
                } elseif ($operand->isLabel()) {
                    echo "[" . PrinterUtility::printWord($operand->value->value) . "]";
                    echo " (" . $operand->value->name . ")";
                } elseif ($operand->isExpression()) {
                    echo "[" . PrinterUtility::printExpression($operand->value) . "]";
                }

                $nextOperandIndex += 1;
                continue;
            }

            echo "Unknown Operand Type: {$operand->type->name}";
            $nextOperandIndex += 1;
        }
    }
}