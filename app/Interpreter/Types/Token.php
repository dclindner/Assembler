<?php

namespace App\Interpreter\Types;

class Token
{
    public function __construct(
        public TokenType $type,
        public string|int|null $value = null,
        public int $position = 0,
    )
    {
    }

    public function __toString() {
        return $this->type->name . ($this->value !== null ? ": {$this->value}" : "") . ($this->position !== 0 ? ", at position: {$this->position}" : "");
    }
}
