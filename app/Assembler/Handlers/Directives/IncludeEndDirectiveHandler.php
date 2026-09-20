<?php

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;

final class IncludeEndDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        // $this->services->context->endInclude();

        // $this->services->context->setImportState(false);
        $this->services->labelHandler->setContext($this->services->context->currentLocalId());

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [],
            0,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::includeEnd();
    }
}