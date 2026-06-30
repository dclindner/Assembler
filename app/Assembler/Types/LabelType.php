<?php

namespace App\Assembler\Types;

enum LabelType: string
{
    case Nested = 'nested';
    case Local = 'local';
    case Global = 'global';
    case External = 'external';
}