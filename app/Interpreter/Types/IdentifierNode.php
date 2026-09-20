<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

class IdentifierNode extends Node
{
    public function __construct(public string $value)
    {
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
