<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\ParseResults;

interface ParserCommands
{
    public function parse(string $fileContents): ParseResults;
}
