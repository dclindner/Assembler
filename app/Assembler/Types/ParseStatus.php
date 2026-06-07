<?php

namespace App\Assembler\Types;

enum ParseStatus
{
    case NoErrors;
    case WithWarnings;
    case WithErrors;
}