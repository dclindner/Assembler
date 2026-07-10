<?php

namespace App\Interpreter\Types;

class Number {
    public function __construct(public int $value, public NumberType $type = NumberType::INT)
    {
    }

    public function __toString()
    {
        return (string)$this->value;
    }
}
