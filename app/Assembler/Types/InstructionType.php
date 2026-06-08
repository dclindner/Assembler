<?php

namespace App\Assembler\Types;

enum InstructionType: string
{
    case INSTRUCTION = "Instruction";
    case DIRECTIVE = "Directive";
    case DATA = "Data";
}