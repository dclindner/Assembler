<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

enum TokenType
{
    case AND;
    case DIVIDE;
    case EXPONENT;
    case EXPRESSION;
    case IDENTIFIER;
    case LPAREN;
    case MINUS;
    case MODE_BINARY;
    case MODE_HEX;
    case MODE_INTEGER;
    case MODE_OCTAL;
    case MODULO;
    case MULTIPLY;
    case NUMBER;
    case OR;
    case PLUS;
    case PRINTTREE;
    case RPAREN;
    case XOR;
}