<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

use Stringable;

/**
 * Expression - An AST of Arithmetic Nodes
 *
 * @copyright 2026 All Rights Reserved.>
 */
class Expression implements Stringable
{
    public function __construct(
        public Node $node,
        public ?NumberType $mode = null,
        public ?int $value = null,
        public ?bool $printExpression = false,
        public ?bool $printTree = false
    ) {}

    public function __toString(): string
    {
        return (string) $this->node;
    }
}
