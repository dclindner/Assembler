<?php

declare(strict_types=1);

namespace App\Interpreter\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Interpreter\Types\MultiplyNode;
use App\Interpreter\Types\Node;
use App\Interpreter\Types\AddNode;
use App\Interpreter\Types\AndNode;
use App\Interpreter\Types\DivideNode;
use App\Interpreter\Types\ExponentNode;
use App\Interpreter\Types\Expression;
use App\Interpreter\Types\IdentifierNode;
use App\Interpreter\Types\MinusNode;
use App\Interpreter\Types\ModuloNode;
use App\Interpreter\Types\Number;
use App\Interpreter\Types\NumberNode;
use App\Interpreter\Types\OrNode;
use App\Interpreter\Types\PlusNode;
use App\Interpreter\Types\SubtractNode;
use App\Interpreter\Types\XorNode;
use Exception;
use ReflectionClass;

/**
 * Interpreter - Given a tree of parsed nodes, evaluate the expression.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class Interpreter {

    public function __construct(private Expression $expression, private ?LabelHandler $labelHandler = null, private int $localId = 1)
    {
    }

    public function interpret(): Number
    {
        return $this->visit($this->expression->node);
    }

    /**
     * Visit - A method which is called recursively to evaluate an expression.
     *
     * @param Node $node
     * @return Number
     */
    private function visit(Node $node): Number
    {
        $method_name = 'visit_' . (new ReflectionClass($node))->getShortName();

        if (method_exists($this, $method_name)) {
            /** @var Number $result */
            $result = $this->{$method_name}($node);
            return $result;
        }

        throw new Exception("No visit_ method for node");
    }

    //
    // Node Type Evaluators
    //

    private function visit_IdentifierNode(IdentifierNode $node): Number
    {
        if (! $this->labelHandler) {
            throw new Exception("Identifier '{$node->value}' cannot be resolved without a LabelHandler.");
        }

        $label = $this->labelHandler->findLabelByString($node->value, [LabelType::Local, LabelType::Extern], $this->localId);

        if (\is_null($label)){
            throw new Exception("Unable to resolve identifier '{$node->value}'.");
        }

        if ($label->state === LabelState::Unresolved) {
            throw new Exception("Label is still pending resolution: '{$node->value}'.");
        }

        $value = $label->value;

        // Resolve Label reference.
        return new Number($value);
    }

    private function visit_NumberNode(NumberNode $node): Number
    {
        return new Number($node->value);
    }

    private function visit_AddNode(AddNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value + $b->value);
    }

    private function visit_SubtractNode(SubtractNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value - $b->value);
    }

    private function visit_MultiplyNode(MultiplyNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value * $b->value);
    }

    private function visit_ModuloNode(ModuloNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        if ($b->value === 0) {
            throw new Exception("Modulo by zero math error");
        }

        return new Number($a->value % $b->value);
    }

    private function visit_OrNode(OrNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value | $b->value);
    }

    private function visit_AndNode(AndNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value & $b->value);
    }

    private function visit_XorNode(XorNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        return new Number($a->value ^ $b->value);
    }

    private function visit_ExponentNode(ExponentNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        if ($b->value < 0) {
            throw new Exception("Negative exponents are not supported for integer arithmetic.");
        }

        return new Number((int) ($a->value ** $b->value));
    }

    private function visit_DivideNode(DivideNode $node): Number
    {
        $a = $this->visit($node->node_a);
        $b = $this->visit($node->node_b);

        if ($b->value === 0) {
            throw new Exception("Divide by zero math error");
        }

        return new Number(intdiv($a->value,  $b->value));
    }

    private function visit_PlusNode(PlusNode $node): Number
    {
        return $this->visit($node->node);
    }

    private function visit_MinusNode(MinusNode $node): Number
    {
        $v = $this->visit($node->node);

        return new Number(-$v->value);
    }
}
