<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\Instruction;

/**
 * Directive Context - Assembler API for Directive Handling Processer.
 *
 * @copyright 2026 All Rights Reserved.
 */
interface DirectiveContext extends InstructionContext
{
    public function addData(Instruction $instruction): void;

    public function isImportActive(): bool;

    public function isHandlingIncludes(): bool;
}
