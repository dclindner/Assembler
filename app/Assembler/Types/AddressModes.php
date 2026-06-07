<?php

namespace App\Assembler\Types;

enum AddressModes: int
{
    case Register = 0;
    case Immediate = 1;
    case MemoryIndirect = 2;
    case RegisterIndirect = 3;
    case NotApplicable = 4; // This can be used for instructions that don't require an operand or have a fixed addressing mode.

}