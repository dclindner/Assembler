<?php

namespace App\Interpreter\Types;

enum NumberType: int
{
    case NONE = 1;
    case INT = 2;
    case HEX = 3;
    case BINARY = 4;
    case OCTAL = 5;
}