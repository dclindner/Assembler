<?php

namespace App\Assembler\Types;

enum CommaLocale: int
{
    case NONE = 0;
    case DESTINATION = 1;
    case INDEXED = 2;
}