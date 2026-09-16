<?php

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;

class IncludeBeginDirectiveHandler implements DirectiveHandler
{
    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        return DirectiveEffect::includeBegin();
    }
}