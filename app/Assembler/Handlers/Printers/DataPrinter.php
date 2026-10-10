<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

use App\Assembler\Types\Instruction;

/**
 * Data Printer
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DataPrinter
{
    /**
     * Handle Printing of Data Definitions within a Data Block
     *
     * @param Instruction $instruction
     * @return void
     */
    public static function handle(Instruction $instruction): void
    {
        PrinterUtility::printAddress($instruction);
        if ($instruction->operands[0]->isDataLabel()) {
            echo "{$instruction->operands[0]->value->name}: ";
        }

        $data = array_slice($instruction->operands, 1);

        $numData = count($data);

        foreach($data as $index => $value) {
            if ($value->isDataWord()) {
                echo PrinterUtility::printWord($value->value);
            } elseif ($value->isDataString()) {
                echo PrinterUtility::printString($value->value);
            } elseif ($value->isDataByte()) {
                echo PrinterUtility::printByte($value->value);
            } elseif ($value->isExpression()) {
                echo PrinterUtility::printExpression($value->value);
            }

            if ($index < ($numData - 1)) {
                echo ", ";
            }
        }

        echo "\n";
    }
}