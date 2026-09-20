<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum OperandType
{
    case Register;
    // case Immediate = 1;
    // case RegisterIndirect = 2;
    // case MemoryDirect = 3;
    // case Swap = 4;
    case String;
    case Number;
    case Label;
    // case LabelIndirect;
    case Text;
    case DataLabel;
    case DataWord;
    case DataByte;
    case DataString;
    case Expression;
    case Unknown;
    case NotApplicable;
}