<?php

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\Operand;

final class RoDataDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        /** @var Operand[] $operands */
        $operands = array_map([$this->services->operandParser, 'parseImmediate'], $tokens);
        $address = 0;

        if (count($operands) === 1) {
            if ($operands[0]->isImmediate() && $operands[0]->isNumber()) {
                $address = $operands[0]->value;
            } else {
                $this->services->context->error("Invalid address value for .rodata directive.\n");
            }
        } elseif (count($operands) === 0) {
            // Assume Auto Assignment
            $this->services->context->debug(fn(): string => "Auto Address assignment for .rodata directive.\n");
        } else {
            $this->services->context->error("The .rodata directive accepts only one address.\n");

            return DirectiveEffect::unchanged();
        }

        // $this->services->context->setDataState(true);

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            $operands,
            $address,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::data();
    }
}