<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

use App\Assembler\Types\Instruction;
use App\Interpreter\Types\Expression;

/**
 * General Printer Utility Functions.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class PrinterUtility
{
    /**
     * Print Leading Address Location
     *
     * @param Instruction $instruction
     * @return void
     */
    public static function printAddress(Instruction $instruction): void
    {
        echo "0x" . sprintf('%04x', $instruction->address) . ":    ";
    }

    /**
     * Print Leading Space for General Directives.
     *
     * @param Instruction $instruction
     * @return void
     */
    public static function printAddress6(Instruction $instruction): void
    {
        echo "0x" . sprintf('%04x', $instruction->address) . ":      ";
    }

    /**
     * Print Expression
     *
     * @param Expression $expression
     * @return string
     */
    public static function printExpression(Expression $expression): string
    {
        return $expression . " {" . 
            (is_null($expression->value) 
                ? "null" 
                : sprintf("0x%04x", $expression->value)) . 
            "}";
    }

    /**
     * Print Hex Byte Value
     *
     * @param integer|null $value
     * @return string
     */
    public static function printByte(int|null $value): string
    {
        if (\is_null($value)) {
            return '';
        }

        return "0x" . sprintf("%02x", $value);
    }

    /**
     * Print Hex Word Value
     *
     * @param integer|null $value
     * @return string
     */
    public static function printWord(int|null $value): string
    {
        if (\is_null($value)) {
            return '';
        }

        return "0x" . sprintf("%04x", $value);
    }

    /**
     * Print String Value in Quotes
     *
     * @param string|null $value
     * @return string
     */
    public static function printString(string|null $value): string
    {
        if (\is_null($value)) {
            return '';
        }

        return "'" . $value . "'";
    }
}