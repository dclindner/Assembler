<?php

namespace App\Assembler\Types;

enum OperandType: int
{
    case Register = 0;
    case Immediate = 1;
    case Memory = 2;
    case Label = 3;
}