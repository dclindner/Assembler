<?php

namespace App\Assembler\Types;

enum OperandType: int
{
    case Register = 0;
    case Immediate = 1;
    case MemoryIndirect = 2;
    case RegisterIndirect = 3;
    case Label = 4;
    case Data = 5;
    case Text = 6;
    case Unknown = 7;
}