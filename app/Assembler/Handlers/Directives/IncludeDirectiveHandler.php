<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\HandlesDirective;

/**
 * Include Directive Handler
 *
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::INCLUDE)]
final class IncludeDirectiveHandler implements DirectiveHandler
{
    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        return DirectiveEffect::include($tokens);
    }
}
