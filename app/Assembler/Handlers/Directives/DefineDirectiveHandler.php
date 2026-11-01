<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;

use function is_null;

/**
 * Define Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::DEFINE)]
final readonly class DefineDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services) {}

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        if (count($tokens) !== 3) {
            $this->services->context->debug(fn () => 'Processing Tokens: '.implode('|', $tokens)."\n");
            $this->services->context->error("The .define directive requires a formatted assigment statement.\n");

            return DirectiveEffect::unchanged();
        }

        // First: take the label (left-side of assignment, and create a Label object)
        $label = $this->services->labelService->parseLabel($tokens[0]);

        if (is_null($label)) {
            $this->services->context->error("The .define directive contains an invalid label.\n");

            return DirectiveEffect::unchanged();
        }

        // Validate that the next token is an '='.
        if ($tokens[1] !== '=') {
            $this->services->context->error("The .define directive is not a valid assignment.\n");

            return DirectiveEffect::unchanged();
        }

        $operand = $this->services->operandParser->parseImmediate($tokens[2]);

        if (! $operand->isImmediate() || $operand->type === OperandType::Unknown) {
            $this->services->context->error("The .define directive contains an invalid value definition.\n");

            return DirectiveEffect::unchanged();
        }

        $id = $this->services->context->currentLocalId();
        $this->services->context->debug(fn () => ".define of type {$operand->type->name} being created with localId: {$id}\n");

        $has_value = $operand->isNumber() || ($operand->isExpression() && ! is_null($operand->value->value));
        $this->services->context->debug(fn () => '.define has value: '.($has_value ? 'TRUE' : 'FALSE').", for type: {$operand->type->name}.\n");

        $value = $operand->isNumber()
            ? $operand->value
            : ($operand->isExpression()
                ? $operand->value->value ?? 0
                : 0
            );

        $state = $has_value ? LabelState::Resolved : LabelState::Unresolved;

        $new_label = $this->makeLabelForDefine($label, $value, $state, $id);

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [new Operand(OperandType::Label, $new_label), $operand],
            null,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::code();
    }

    private function makeLabelForDefine(string $label, int $value, LabelState $state, int $localId): Label
    {
        if ($this->services->context->isImportActive()) {
            return $this->services->labelService->makeImportedLabel($label, $value, $state, $localId);
        }

        return $this->services->labelService->makeGlobalLabelPair($label, $value, $state, $localId);
    }
}
