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
 * RoData Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::RODATA)]
final class RoDataDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $operandCount = count($tokens);

        if ($operandCount > 1) {
            $this->services->context->error(
                "The .rodata directive accepts zero or one address.\n"
            );

            return DirectiveEffect::unchanged();
        }

        $address = 0;
        $operands = [];

        if ($operandCount === 1) {
            if ($tokens[0] === 'auto') {
                $this->setAutoAssignment();
            } else {
                $operands[] = $this->services->operandParser->parseImmediate($tokens[0]);
    
                if (! $operands[0]->isImmediate() || ! $operands[0]->isNumber()) {
                    $this->services->context->error(
                        "Invalid address value for .rodata directive.\n"
                    );
    
                    return DirectiveEffect::unchanged();
                }
    
                $address = $operands[0]->value;
            }
        } else {
            $this->setAutoAssignment();
        }

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            $operands,
            $address,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::unchanged();
    }

    private function setAutoAssignment(): void
    {
        $this->services->context->debug(
            fn(): string => "Auto Address assignment for .rodata directive.\n"
        );
    }
}