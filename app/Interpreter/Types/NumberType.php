<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

enum NumberType
{
    case NONE;
    case INT;
    case HEX;
    case BINARY;
    case OCTAL;
}
