<?php

namespace App\Assembler\Contracts;

use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;

interface DirectiveHandler
{
    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect;
}