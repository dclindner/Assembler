<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

use App\Assembler\Types\Instruction;

/**
 * Instruction Printer
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class InstructionPrinter
{
    /**
     * Handle Printing Assembly Instructions with Operands
     *
     * @param Instruction $instruction
     * @return void
     */
    public static function handle(Instruction $instruction): void
    {
        PrinterUtility::printAddress6($instruction);
        echo PrinterUtility::printWord($instruction->encoding[0]);

        if (array_key_exists(1, $instruction->encoding)) {
            echo ' ' . PrinterUtility::printWord($instruction->encoding[1]);
        } else {
            echo '       ';
        }

        if ($instruction->isInstruction()) {
            echo "    {$instruction->opcode->mnemonic} ";
            OperandPrinter::handle($instruction);
            echo "\n";
        }
    }
}