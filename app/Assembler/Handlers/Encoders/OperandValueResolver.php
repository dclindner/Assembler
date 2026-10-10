<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Encoders;

use App\Assembler\Types\Operand;
use App\Interpreter\Engine\Interpreter;
use App\Services\LabelService;

/**
 * Operand Value Resolver
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class OperandValueResolver
{
    public function __construct(
        private LabelService $labelService,
    ) {
    }

    public function resolve(Operand $operand): ?int
    {
        if ($operand->isLabel()) {
            
            return (int) $operand->value->value;
        }

        if ($operand->isExpression()) {
            if ($operand->value->value === null) {
                /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                $operand->value->value = new Interpreter(
                    $operand->value,
                    $this->labelService
                )->interpret()->value;
            }

            return (int) $operand->value->value;
        }

        if ($operand->isNumber()) {

            return (int) $operand->value;
        }

        return null;
    }
}