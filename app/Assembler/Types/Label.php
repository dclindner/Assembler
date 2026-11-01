<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use Stringable;

/**
 * Label
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Label implements Stringable
{
    public function __construct(
        public string $name = '',
        public int $value = 0,
        public LabelType $type = LabelType::Local,
        public LabelState $state = LabelState::Unresolved,
        public int $scopeId = 0,    // Defines where it is relevant
        public int $localId = 0,    // Defines where it was defined.
    ) {}

    public function __toString(): string
    {
        return "Label(name: {$this->name}, type: {$this->type->name}, state: {$this->state->name}, value: 0x".dechex($this->value).", scopeId: {$this->scopeId}, localId: {$this->localId})";
    }
}
