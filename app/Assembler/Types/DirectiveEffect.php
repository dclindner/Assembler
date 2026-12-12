<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use Exception;

/**
 * Directive Effect
 *
 * This class supports directive state mutations following execution of the directive
 * handler.  It conveys mutation intent which is then handled by a calling process
 * (i.e. Parser).
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final readonly class DirectiveEffect
{
    /** @param string[] $tokens */
    public function __construct(
        public ?bool $dataState = null,
        public ?bool $bssState = null,
        public ?bool $importState = null,
        public ?bool $includeInProcess = null,
        public ?bool $processInclude = null,
        public ?array $tokens = null,
    ) {}

    public static function unchanged(): self
    {
        return new self;
    }

    public static function data(Directive $type): self
    {
        if ($type !== Directive::BSS && $type !== Directive::RODATA) {
            throw new Exception('Invalid Section type for data directive handler.');
        }

        if ($type === Directive::BSS) {
            return new self(bssState: true);
        }

        return new self(dataState: true);
    }

    public static function code(): self
    {
        return new self(dataState: false);
    }

    public static function includeBegin(): self
    {
        return new self(includeInProcess: true);
    }

    public static function includeEnd(): self
    {
        return new self(includeInProcess: false, importState: false);
    }

    public static function processInclude(): self
    {
        return new self(processInclude: true);
    }

    public static function import(bool $active): self
    {
        return new self(importState: $active);
    }

    /** @param string[] $tokens */
    public static function include(array $tokens): self
    {
        return new self(tokens: $tokens);
    }
}
