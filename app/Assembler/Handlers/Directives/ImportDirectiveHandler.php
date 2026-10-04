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
 * Import Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::IMPORT)]
final class ImportDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (count($tokens) > 0) {
            $this->services->context->error(".import directives do not require any operands.\n");

            return DirectiveEffect::unchanged();
        }

        // Ignore directive when not part of an included file.
        if (! $this->services->context->isHandlingIncludes()) {

            return DirectiveEffect::unchanged();
        }

        // $this->services->context->setImportState(true);
        
        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [],
            0,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::import(true);
    }
}