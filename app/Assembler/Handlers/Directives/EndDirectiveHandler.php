<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;

/**
 * End Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::END)]
final class EndDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (count($tokens) > 0) {
            $this->services->context->error("The .end directive stands alone without operands.\n");

            return DirectiveEffect::unchanged();
        }
        
        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [],
            0,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::code();
    }
}