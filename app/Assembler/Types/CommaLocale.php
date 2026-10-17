<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum CommaLocale: int
{
    case NONE = 0;
    case REGISTER = 1;
    case INDEXED = 2;
}
