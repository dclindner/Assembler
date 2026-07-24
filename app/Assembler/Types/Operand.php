<?php

namespace App\Assembler\Types;

class Operand
{
    public Label|array|string|int $value;
    public OperandType $type;

    public function __construct(OperandType $type, Label|string|int $value)
    {
        $this->type = $type;
        $this->value = $value;
    }

    public function __toString()
    {
        return "Operand(type: {$this->type->name}, value: " . (is_string($this->value) ? "'" . $this->value . "'" : (is_numeric($this->value) ? "0x" . dechex($this->value) : $this->value->__toString())) . ")";
    }
}