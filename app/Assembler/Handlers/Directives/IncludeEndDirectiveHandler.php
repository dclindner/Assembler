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
 * Include End Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::INCLUDE_END)]
final readonly class IncludeEndDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services) {}

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $this->services->labelService->setContext($this->services->context->currentLocalId());

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [],
            0,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::includeEnd();
    }
}
