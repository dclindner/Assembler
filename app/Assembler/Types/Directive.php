<?php

declare(strict_types=1);

namespace App\Assembler\Types;

enum Directive: string
{
    case BSS = '.bss';
    case CODE = '.code';
    case DATA = '.data';
    case DEFINE = '.define';
    case END = '.end';
    case EXTERNAL = '.extern';
    case GLOBAL = '.global';
    case IMPORT = '.import';
    case INCLUDE = '.include';
    case INCLUDE_BEGIN = '.include_begin';
    case INCLUDE_END = '.include_end';
    case LABEL = '.label';
    case ORIGIN = '.origin';
    case RODATA = '.rodata';
    case SECTION = '.section';
    case TEXT = '.text';
}
