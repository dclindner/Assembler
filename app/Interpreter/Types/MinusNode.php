<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

class MinusNode extends Node
{
    public function __construct(public Node $node) {}

    public function __toString(): string
    {
        return "(-{$this->node})";
    }
}
