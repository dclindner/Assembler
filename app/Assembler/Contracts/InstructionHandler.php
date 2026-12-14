<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\OpCode;

/**
 * Instruction Handler Interface
 *
 * @copyright 2026 All Rights Reserved.
 */
interface InstructionHandler
{
    /** @param string[] $tokens */
    public function handle(OpCode $opcode, array $tokens): void;
}
