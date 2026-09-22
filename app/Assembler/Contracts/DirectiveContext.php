<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\Instruction;
use Closure;

/**
 * Directive Context - Assembler API for Directive Handling Processer.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
interface DirectiveContext
{
    public function addInstruction(Instruction $instruction): void;
    
    public function addData(Instruction $instruction): void;

    public function isImportActive(): bool;

    public function isHandlingIncludes(): bool;

    public function currentRow(): int;

    public function currentLocalId(): int;

    public function debug(Closure $provider): void;

    public function error(string $message): void;

    public function warning(string $message): void;
}