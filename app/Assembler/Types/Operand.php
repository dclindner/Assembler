<?php

namespace App\Assembler\Types;

class Operand
{
    public string|int $value;

    public OperandType $type;

    public function __construct(OperandType $type, string|int $value)
    {
        $this->value = $value;
        $this->type = $type;
    }

    public function __toString()
    {
        return "Operand(value: {$this->value}, type: {$this->type->name})";
    }
}