<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Resolution;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\ParseResults;
use App\Interpreter\Engine\Interpreter;
use Closure;

/**
 * Expression Resolver
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class ExpressionResolver
{
    /**
     * @param Closure(int, Closure(): string): void $debugLog
     */
    public function __construct(
        private LabelHandler $labelHandler,
        private Closure $debugLog,
    ) {
    }

    public function resolve(ParseResults $parseResults): void
    {
        ($this->debugLog)(
            0,
            fn(): string => "Resolving Define Expressions\n"
        );

        foreach ($parseResults->instructions as $index => $instruction) {
            if (! $instruction->isDirective()) {
                continue;
            }

            if ($instruction->opcode !== Directive::DEFINE) {
                continue;
            }

            $labelOperand = $instruction->operands[0] ?? null;
            $expressionOperand = $instruction->operands[1] ?? null;

            if (
                $labelOperand === null
                || ! $labelOperand->isLabel()
                || $labelOperand->value->type !== LabelType::Local
            ) {
                continue;
            }

            if (
                $expressionOperand === null
                || ! $expressionOperand->isExpression()
            ) {
                continue;
            }

            if ($expressionOperand->value->value === null) {
                /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                $expressionOperand->value->value = new Interpreter(
                    $expressionOperand->value,
                    $this->labelHandler
                )->interpret()->value;
            }

            /** @disregard P1056 */
            $labelOperand->value->value = $expressionOperand->value->value;

            $labelOperand->value->state = LabelState::Resolved;

            ($this->debugLog)(
                $index,
                fn(): string => "Updating Define Expression:\n{$instruction}\n"
            );
        }
    }
}