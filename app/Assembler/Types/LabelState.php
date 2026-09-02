<?php

namespace App\Assembler\Types;

enum LabelState
{
    case Unresolved;
    case Resolved;
}