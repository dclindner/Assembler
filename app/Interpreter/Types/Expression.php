<?php

namespace App\Interpreter\Types;

/**
 * Expression - An AST of Arithmetic Nodes
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Expression
{
    public function __construct(public ?Node $node = null, public ?NumberType $mode = null)
    {
    }

    public function __toString(): string
    {
        return $this->node . " = ";
    }
}
