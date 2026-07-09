<?php

namespace App\Interpreter;

class Node
{
}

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

class AddNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b)
    {
    }

    public function __toString() {
        return "({$this->node_a}+{$this->node_b})";
    }
}

class SubtractNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b)
    {
    }

    public function __toString() {
        return "({$this->node_a}-{$this->node_b})";
    }
}

class MultiplyNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b)
    {
    }

    public function __toString() {
        return "({$this->node_a}*{$this->node_b})";
    }
}

class ModuloNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b)
    {
    }

    public function __toString() {
        return "({$this->node_a}%{$this->node_b})";
    }
}

class DivideNode extends Node
{
    public function __construct(public Node $node_a, public Node $node_b)
    {
    }

    public function __toString() {
        return "({$this->node_a}/{$this->node_b})";
    }
}

class PlusNode extends Node
{

    public function __construct(public Node $node)
    {
    }

    public function __toString() {
        return "(+{$this->node})";
    }
}

class MinusNode extends Node
{

    public function __construct(public Node $node)
    {
    }

    public function __toString() {
        return "(-{$this->node})";
    }
}
