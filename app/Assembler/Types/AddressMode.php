<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum AddressMode: int
{
    case Register = 0;
    case Immediate = 1;
    case RegisterIndirect = 2;
    case MemoryDirect = 3;
    case NotApplicable = 4;

}
