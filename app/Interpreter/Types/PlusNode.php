<?php

namespace App\Interpreter\Types;


class PlusNode extends Node
{
    public function __construct(public Node $node)
    {
    }

    public function __toString() {
        return "(+{$this->node})";
    }
}