<?php

namespace App\Interpreter\Types;

class IdentifierNode extends Node
{
    public function __construct(public string $value)
    {
    }

    public function __toString()
    {
        return $this->value;
    }
}
