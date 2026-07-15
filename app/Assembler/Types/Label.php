<?php

namespace App\Assembler\Types;

/**
 * Label
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Label
{
    public function __construct(
        public string $value = "",
        public int $address = 0,
        public LabelType $type = LabelType::Local,
        public int $scopeId = 0,
        public int $localId = 0,
    )
    {
    }

    public function __toString()
    {
        return "Label(value: {$this->value}, type: {$this->type->name}, address: 0x" . dechex($this->address) . ", scopeId: {$this->scopeId}, localId: {$this->localId})";
    }
}