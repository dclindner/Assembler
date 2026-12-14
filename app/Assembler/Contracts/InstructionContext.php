<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\Instruction;

/**
 * Instruction Context - Assembler API for Instruction Handling Processer.
 *
 * @copyright 2026 All Rights Reserved.
 */
interface InstructionContext extends ParserContext
{
    public function addInstruction(Instruction $instruction): void;
}
