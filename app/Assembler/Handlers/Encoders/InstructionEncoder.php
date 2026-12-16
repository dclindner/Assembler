<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Encoders;

use App\Assembler\Engine\Encoder;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\OpCode;
use App\Services\LabelService;
use LogicException;

/**
 * Instruction Encoder
 *
 * Creates the machine code for each instruction and their operands.
 *
 * @copyright 2026 All Rights Reserved.
 */
final readonly class InstructionEncoder
{
    private OperandValueResolver $valueResolver;

    public function __construct(
        private LabelService $labelService,
    ) {
        $this->valueResolver = new OperandValueResolver($labelService);
    }

    /** @return int[] */
    public function encode(Instruction $instruction): array
    {
        if (! $instruction->opcode instanceof OpCode) {
            throw new LogicException(
                'Instruction must contain an OpCode.'
            );
        }

        $opcode = $instruction->opcode->code << 8;
        $secondOperand = null;

        $opcode = $this->encodeFirstOperand(
            $opcode,
            $instruction,
            $secondOperand
        );

        if ($instruction->opcode->dcode !== null) {
            $opcode |= $instruction->opcode->dcode;
            echo "Encoding (with dcode) {$opcode}\n";
        }

        $opcode = $this->encodeSecondOperand(
            $opcode,
            $instruction,
            $secondOperand
        );

        if ($secondOperand === null) {
            echo "Encoding DefaultSCode\n";
            $opcode = $this->encodeDefaultSCode(
                $opcode,
                $instruction->opcode
            );
        }

        return $secondOperand === null
            ? [$opcode]
            : [$opcode, $secondOperand];
    }

    /**
     * Encode First Operand
     */
    private function encodeFirstOperand(
        int $opcode,
        Instruction $instruction,
        ?int &$secondOperand,
    ): int {
        $operand = $instruction->operands[0] ?? null;

        if ($operand === null) {

            return $opcode;
        }

        if ($operand->isRegister()) {
            $opcode |= $operand->value->id();

            return $opcode;
        }

        if ($operand->isRegisterIndirect()) {
            $opcode |= Encoder::MODE_REGISTERINDIRECT << Encoder::MODE;

            return $opcode;
        }

        if ($operand->isImmediate()) {
            $opcode |= Encoder::MODE_IMMEDIATE << Encoder::MODE;
        }

        if ($operand->isMemoryDirect()) {
            $opcode |= Encoder::MODE_MEMORYDIRECT << Encoder::MODE;
        }

        if ($operand->isImmediate() || $operand->isMemoryDirect()) {
            $secondOperand = $this->valueResolver->resolve($operand);
        }

        return $opcode;
    }

    /**
     * Encode Second Operand
     */
    private function encodeSecondOperand(
        int $opcode,
        Instruction $instruction,
        ?int &$secondOperand,
    ): int {
        $operand = $instruction->operands[1] ?? null;

        if ($operand === null) {
            if ($instruction->opcode instanceof OpCode) {
                $opcode |= $instruction->opcode->scode << Encoder::SMODE;
                echo "Encoding (with scode from encodeSecondOperand - Operand null) {$opcode}\n";
            }
            
            return $opcode;
        }

        if ($operand->isRegister2Register() && $operand->isRegister()) {
            $sourceOperand = $instruction->operands[2] ?? $operand;

            if ($sourceOperand->isRegister()) {
                $opcode |= $sourceOperand->value->id() << Encoder::SMODE;
            }

            return $opcode;
        }

        if ($operand->isRegisterIndirect() && $operand->isRegister()) {
            $opcode |= Encoder::MODE_REGISTERINDIRECT << Encoder::MODE;
            $opcode |= $operand->value->id() << Encoder::SMODE;

            return $opcode;
        }

        if ($operand->isMemoryDirect()) {
            $opcode |= Encoder::MODE_MEMORYDIRECT << Encoder::MODE;
            $secondOperand = $this->valueResolver->resolve($operand);

            return $opcode;
        }

        if ($operand->isImmediate()) {
            $opcode |= Encoder::MODE_IMMEDIATE << Encoder::MODE;

            if ($instruction->opcode instanceof OpCode
                && $instruction->opcode->scode !== null
            ) {
                $opcode |= $instruction->opcode->scode << Encoder::SMODE;
                echo "Encoding (with scode from encodeSecondOperand) {$opcode}\n";
            }

            if (
                $operand->isNumber()
                && $instruction->opcode instanceof OpCode
                && $instruction->opcode->embed
            ) {
                $opcode |= (int) $operand->value << Encoder::SMODE;
            } else {
                $secondOperand = $this->valueResolver->resolve($operand);
            }
        }

        return $opcode;
    }

    /**
     * Encode Default SCODE
     *
     * This function handles conditions where SMODE must contain a static value,
     * and where SMODE imbeds an immediate value.
     */
    private function encodeDefaultSCode(
        int $opcode,
        OpCode $opCode,
    ): int {
        if ($opCode->scode !== null) {
            $opcode |= $opCode->scode << Encoder::SMODE;
            echo "Encoding (with scode) {$opcode}\n";
        }

        if ($opCode->embed) {
            $opcode |= 1 << Encoder::SMODE;
        }

        return $opcode;
    }
}
