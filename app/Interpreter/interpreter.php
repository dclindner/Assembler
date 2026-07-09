<?php

require_once __DIR__ . '/nodes.php';
require_once __DIR__ . '/values.php';

class Interpreter {
    public function __construct()
    {
    }

    public function visit(Node $node): Number
    {
        $method_name = 'visit_' . (new ReflectionClass($node))->getShortName();

        if (method_exists($this, $method_name)) {
            return $this->{$method_name}($node);
        }

        throw new Exception("No visit_ method for node");
    }

    public function visit_NumberNode(NumberNode $node): Number
    {
        return new Number($node->value);
    }

    public function visit_AddNode(AddNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value + $b->value);
    }

    public function visit_SubtractNode(SubtractNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value - $b->value);
    }

    public function visit_MultiplyNode(MultiplyNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value * $b->value);
    }

    public function visit_ModuloNode(ModuloNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value % $b->value);
    }

    public function visit_DivideNode(DivideNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        if ($b->value == 0) {
            throw new Exception("Runtime math error");
        }

        return new Number($a->value / $b->value);
    }

    public function visit_PlusNode(PlusNode $node): Number
    {
        return $this->visit($node->node);
    }

    public function visit_MinusNode(MinusNode $node): Number
    {
        $v = $this->visit($node->node);

        return new Number(-$v->value);
    }
}
