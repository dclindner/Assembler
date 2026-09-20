<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Encoding;

use App\Assembler\Engine\Encoder;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\OpCode;

/**
 * Instruction Encoder
 * Creates the machine code for each instruction and their operands.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class InstructionEncoder
{
    private OperandValueResolver $valueResolver;

    public function __construct(
        private LabelHandler $labelHandler,
    ) {
        $this->valueResolver = new OperandValueResolver($labelHandler);
    }

    /** @return int[] */
    public function encode(Instruction $instruction): array
    {
        if (! $instruction->opcode instanceof OpCode) {
            throw new \LogicException(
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
        }

        $opcode = $this->encodeSecondOperand(
            $opcode,
            $instruction,
            $secondOperand
        );

        if ($secondOperand === null) {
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
     *
     * @param integer $opcode
     * @param Instruction $instruction
     * @param integer|null $secondOperand
     * @return integer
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
        }

        if ($operand->isImmediate()) {
            $opcode |= Encoder::MODE_IMMEDIATE << Encoder::MODE;
        }

        if ($operand->isMemoryDirect()) {
            $opcode |= Encoder::MODE_MEMORYDIRECT << Encoder::MODE;
        }

        if ($operand->isRegisterIndirect()) {
            $opcode |= Encoder::MODE_REGISTERINDIRECT << Encoder::MODE;
        }

        if ($operand->isImmediate() || $operand->isMemoryDirect()) {
            $secondOperand = $this->valueResolver->resolve($operand);
        }

        return $opcode;
    }

    /**
     * Encode Second Operand
     *
     * @param integer $opcode
     * @param Instruction $instruction
     * @param integer|null $secondOperand
     * @return integer
     */
    private function encodeSecondOperand(
        int $opcode,
        Instruction $instruction,
        ?int &$secondOperand,
    ): int {
        $operand = $instruction->operands[1] ?? null;

        if ($operand === null) {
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
     * This function handles conditions where SMODE must contain a static value,
     * and where SMODE imbeds an immediate value.
     *
     * @param integer $opcode
     * @param OpCode $opCode
     * @return integer
     */
    private function encodeDefaultSCode(
        int $opcode,
        OpCode $opCode,
    ): int {
        if ($opCode->scode !== null) {
            $opcode |= $opCode->scode << Encoder::SMODE;
        }

        if ($opCode->embed) {
            $opcode |= 1 << Encoder::SMODE;
        }

        return $opcode;
    }
}