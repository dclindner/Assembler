<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum LabelType: string
{
    case Local = 'local';
    case Global = 'global';
    case Extern = 'extern';
    case Unresolved = 'unresolved';
    case Reference = 'reference';
}
