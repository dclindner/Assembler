<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

use Stringable;

class Token implements Stringable
{
    public function __construct(
        public TokenType $type,
        public string|int|null $value = null,
        public int $position = 0,
    ) {}

    public function __toString(): string
    {
        return $this->type->name.($this->value !== null ? ": {$this->value}" : '').($this->position !== 0 ? ", at position: {$this->position}" : '');
    }
}
