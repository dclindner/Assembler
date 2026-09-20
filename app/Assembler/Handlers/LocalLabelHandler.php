<?php

declare(strict_types=1);

namespace App\Assembler\Handlers;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;

/**
 * Local Label Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class LocalLabelHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $label = $tokens[0];

        $foundLabel = $this->services->labelHandler->findLabelByString($label, [LabelType::Local, LabelType::Extern], $this->services->context->currentLocalId());

        if ($foundLabel) {
            $this->services->context->error("Duplicate Local Label Found for label '{$label}'.\n");
            return DirectiveEffect::unchanged();
        }

        $new_label = $this->services->labelHandler->makeLocalLabel($label, 0, LabelState::Unresolved, $this->services->context->currentLocalId());

        $this->services->context->addInstruction( InstructionFactory::directive(
            $directive,
            [new Operand(OperandType::Label, $new_label)],
            0,
            $this->services->context->currentRow(),
        ));

        return DirectiveEffect::code();
    }
}