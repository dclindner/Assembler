<?php

namespace App\Interpreter\Types;

class MinusNode extends Node
{
    public function __construct(public Node $node)
    {
    }

    public function __toString() {
        return "(-{$this->node})";
    }
}