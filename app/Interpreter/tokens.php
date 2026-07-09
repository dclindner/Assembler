<?php

namespace App\Interpreter;

enum TokenType: int
{
    case NUMBER = 0;
    case PLUS = 1;
    case MINUS = 2;
    case MULTIPLY = 3;
    case DIVIDE = 4;
    case LPAREN = 5;
    case RPAREN = 6;
    case MODULO = 7;
}

class Token
{
    public function __construct(
        public TokenType $type,
        public string|int|null $value = null
    )
    {
    }

    public function __toString() {
        return $this->type->name . ($this->value !== null ? ":{$this->value}" : "");
    }
}
