<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\Instruction;
use Closure;

/**
 * Instruction Context - Assembler API for Instruction Handling Processer.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
interface InstructionContext
{
    public function addInstruction(Instruction $instruction): void;

    public function currentRow(): int;

    public function currentLocalId(): int;

    public function debug(Closure $provider): void;

    public function error(string $message): void;

    public function warning(string $message): void;
}