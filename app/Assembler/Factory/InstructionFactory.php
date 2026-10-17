<?php

declare(strict_types=1);

namespace App\Assembler\Factory;

use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\Operand;

/**
 * Instruction Factory
 * Standardized helpers to create instructions for various directive, data and
 * instruction handlers.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class InstructionFactory
{
    /** @param Operand[] $operands */
    public static function directive(
        Directive $directive,
        array $operands,
        ?int $address,
        int $row
    ): Instruction {
        return new Instruction(
            $directive,
            InstructionType::DIRECTIVE,
            $operands,
            0,
            $row,
            $address
        );
    }

    /** @param Operand[] $operands */
    public static function data(
        Directive $directive,
        array $operands,
        ?int $address,
        int $row,
        int $size = 0
    ): Instruction {
        return new Instruction(
            $directive,
            InstructionType::DATA,
            $operands,
            $size,
            $row,
            $address
        );
    }

    /** @param Operand[] $operands */
    public static function opcode(
        OpCode $opcode,
        array $operands,
        int $size,
        int $row
    ): Instruction {
        return new Instruction(
            $opcode,
            InstructionType::INSTRUCTION,
            $operands,
            $size,
            $row
        );
    }
}
