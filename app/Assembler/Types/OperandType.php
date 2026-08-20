<?php

namespace App\Assembler\Types;

enum OperandType: int
{
    case Register = 0;
    case Immediate = 1;
    case RegisterIndirect = 2;
    case MemoryDirect = 3;
    case Swap = 4;
    case Label = 5;
    case LabelIndirect = 6;
    case Text = 7;
    case DataLabel = 8;
    case DataWord = 9;
    case DataByte = 10;
    case DataString = 11;
    case Expression = 12;
    case Unknown = 13;
    case NotApplicable = 14;
}