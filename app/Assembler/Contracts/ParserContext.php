<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use Closure;

/**
 * Parser Context - Assembler API for Essential Handling Processer.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
interface ParserContext
{
    public function currentRow(): int;

    public function currentLocalId(): int;

    public function debug(Closure $provider): void;

    public function error(string $message): void;

    public function warning(string $message): void;
}
