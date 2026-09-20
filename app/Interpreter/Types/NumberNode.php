<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

class NumberNode extends Node
{
    public function __construct(public int $value)
    {
    }

    public function __toString()
    {
        return (string) $this->value;
    }
}