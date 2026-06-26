<?php

namespace App\Assembler\Types;

enum OperandType: int
{
    case Register = 0;
    case Immediate = 1;
    case MemoryDirect = 2;
    case RegisterIndirect = 3;
    case Swap = 4;
    case Label = 5;
    case LabelIndirect = 6;
    case Data = 7;
    case Text = 8;
    case DataLabel = 9;
    case Value = 10;
    case Unknown = 11;
    case NotApplicable = 12;
}