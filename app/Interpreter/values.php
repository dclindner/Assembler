<?php

namespace App\Interpreter;

class Number {
    public function __construct(public int $value, public NumberType $type = NumberType::INT)
    {
    }

    public function __toString()
    {
        return (string)$this->value;
    }
}

enum NumberType: int
{
    case NONE = 1;
    case INT = 2;
    case HEX = 3;
    case BINARY = 4;
    case OCTAL = 5;
}
