<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use App\Assembler\Types\Operand;

/**
 * Code Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::CODE)]
final class CodeDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if ($this->services->context->isHandlingIncludes()) {
            $this->services->context->warning(".code directives are ignored in included files.\n");
            
            return DirectiveEffect::unchanged();
        }

        $token_count = count($tokens);

        if ($token_count > 1) {
            $this->services->context->error("The .code directive cannot support more than one operand.\n");

            return DirectiveEffect::unchanged();
        }

        $address = null;
        /** @var Operand[] $operands */
        $operands = [];

        if ($token_count === 1) {
            $operand = $this->services->operandParser->parseImmediate($tokens[0]);
            
            if (! $operand->isImmediate() || ! $operand->isNumber()) {
                $this->services->context->error("Invalid address value for .code directive.\n");
                return DirectiveEffect::unchanged();
            }

            $address = $operand->value;
            $operands[] = $operand;
        }

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            $operands,
            $address,
            $this->services->context->currentRow()));

        return DirectiveEffect::code();
    }
}