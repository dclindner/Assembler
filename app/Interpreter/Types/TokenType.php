<?php

namespace App\Interpreter\Types;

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
    case OCTALNUMBER = 8;
    case HEXNUMBER = 9;
    case BINARYNUMBER = 10;
    case PRINTTREE = 11;
}