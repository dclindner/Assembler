<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Encoders;

use App\Assembler\Types\Instruction;
use App\Interpreter\Engine\Interpreter;
use App\Services\LabelService;

/**
 * Data Encoder
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DataEncoder
{
    public function __construct(
        private LabelService $labelService,
    ) {
    }

    /** @return int[] */
    public function encode(Instruction $instruction): array
    {
        $encoding = [];

        foreach (array_slice($instruction->operands, 1) as $operand) {
            if ($operand->isDataByte()) {
                $encoding[] = $operand->value;

                continue;
            }

            if ($operand->isDataWord()) {
                $encoding[] = $operand->value & 0xFF;
                $encoding[] = ($operand->value >> 8) & 0xFF;
                
                continue;
            }

            if ($operand->isDataString()) {
                foreach (str_split($operand->value) as $character) {
                    $encoding[] = ord($character);
                }

                continue;
            }

            if ($operand->isExpression()) {
                $value = new Interpreter(
                    $operand->value,
                    $this->labelService
                )->interpret()->value;

                $encoding[] = $value & 0xFF;
                $encoding[] = ($value >> 8) & 0xFF;
            }
        }

        return $encoding;
    }
}