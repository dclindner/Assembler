<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum ParseStatus
{
    case NoErrors;
    case WithWarnings;
    case WithErrors;
}
