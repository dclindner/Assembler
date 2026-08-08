<?php

namespace App\Assembler\Types;

enum RegisterGroupType
{
    case BYTE;
    case WORD;
    case BYTEWORD;
    case SPECIAL;
    case NONE;
}