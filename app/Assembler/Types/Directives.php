<?php

namespace App\Assembler\Types;

enum Directives: string
{
    case DATA = '.data';
    case TEXT = '.text';
    case BSS = '.bss';
    case GLOBAL = '.global';
    case ORIGIN = '.origin';
    case INCLUDE = '.include';
    case CODE = '.code';
    case END = '.end';
    case LABEL = '.label';
}