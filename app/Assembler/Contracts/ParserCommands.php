<?php

namespace App\Assembler\Contracts;

use App\Assembler\Types\ParseResults;

interface ParserCommands
{
    public function parse(string $fileContents): ParseResults;
}