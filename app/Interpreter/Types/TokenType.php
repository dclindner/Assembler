<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

enum TokenType
{
    case AND;
    case BINARYNUMBER;
    case DIVIDE;
    case EXPONENT;
    case EXPRESSION;
    case HEXNUMBER;
    case IDENTIFIER;
    case INTEGERNUMBER;
    case LPAREN;
    case MINUS;
    case MODULO;
    case MULTIPLY;
    case NUMBER;
    case OCTALNUMBER;
    case OR;
    case PLUS;
    case PRINTTREE;
    case RPAREN;
    case XOR;
}