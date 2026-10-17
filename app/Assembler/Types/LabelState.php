<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum LabelState
{
    case Unresolved;
    case Resolved;
}
