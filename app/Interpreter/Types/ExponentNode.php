<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

class ExponentNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b) {}

    public function __toString(): string
    {
        return "({$this->node_a} ** {$this->node_b})";
    }
}
