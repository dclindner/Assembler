<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum OperandType
{
    case DataByte;
    case DataLabel;
    case DataString;
    case DataWord;
    case Expression;
    case Label;
    case NotApplicable;
    case Number;
    case Register;
    case String;
    case Text;
    case Unknown;
}
