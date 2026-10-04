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
 * Origin Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::ORIGIN)]
final class OriginDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (count($tokens) !== 1) {
            $this->services->context->error("The .origin directive requires one operand.\n");

            return DirectiveEffect::unchanged();
        }

        $address = null;

        $operand = $this->services->operandParser->parseImmediate($tokens[0]);

        if (! $operand->isImmediate() || ! $operand->isNumber()) {
            $this->services->context->error("Invalid address value for .origin directive.\n");

            return DirectiveEffect::unchanged();
        }

        $address = $operand->value;
        
        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [$operand],
            $address,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::code();
    }
}