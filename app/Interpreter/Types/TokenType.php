<?php

namespace App\Interpreter\Types;

enum TokenType
{
    case NUMBER;
    case PLUS;
    case MINUS;
    case MULTIPLY;
    case DIVIDE;
    case EXPONENT;
    case OR;
    case AND;
    case XOR;
    case LPAREN;
    case RPAREN;
    case MODULO;
    case OCTALNUMBER;
    case HEXNUMBER;
    case BINARYNUMBER;
    case INTEGERNUMBER;
    case PRINTTREE;
    case EXPRESSION;
}