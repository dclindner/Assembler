<?php

namespace App\Assembler\Contracts;

interface ParserCommands
{
    public function parse(string $fileContents): void;
}