<?php

namespace App\Assembler\Types;

enum OperandType: int
{
    case Register = 0;
    case Immediate = 1;
    case MemoryIndirect = 2;
    case RegisterIndirect = 3;
    case Swap = 4;
    case Label = 5;
    case Data = 6;
    case Text = 7;
    case Unknown = 8;
}