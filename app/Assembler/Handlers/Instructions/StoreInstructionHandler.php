<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Contracts\InstructionHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;

final class StoreInstructionHandler implements InstructionHandler
{
    public function __construct(private InstructionServices $services)
    {
    }

    /**
     * Handle Load Instruction Processing
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     */
    public function handle(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) < 4) {
            $this->services->context->error("STORE requires a destination and a source operand.\n");
            return;
        }

        if ($tokens[2] !== ',') {
            $this->services->context->error("STORE requires the form: destination, source.\n");
            return;
        }

        $destToken = $tokens[1];
        $srcToken  = $tokens[3];

        $destOperand = $this->services->operandParser->parseDestination($destToken, $opcode->dmode ?? [], RegisterGroupType::WORD);
        $srcOperand  = $this->services->operandParser->parseSource($srcToken, $opcode->smode ?? [], RegisterGroupType::BYTEWORD);

        if ($destOperand->type === OperandType::Unknown) {
            $this->services->context->error("STORE destination operand is invalid: {$destToken}\n");
            return;
        }

        if ($srcOperand->type === OperandType::Unknown) {
            $this->services->context->error("STORE source operand is invalid: {$srcToken}\n");
            return;
        }

        if (!in_array($destOperand->mode, $opcode->dmode, true)) {
            $this->services->context->error("STORE destination must be a memory reference or register indirect operand.\n");
            return;
        }

        if (!in_array($srcOperand->mode, $opcode->smode, true)) {
            $this->services->context->error("STORE source must be a register.\n");
            return;
        }

        $instructionSize = in_array($destOperand->mode, [AddressMode::RegisterIndirect], true)
            ? OpCode::OPCODE_SIZE_ONE
            : OpCode::OPCODE_SIZE_TWO;

        $this->services->context->addInstruction(InstructionFactory::opcode($opcode, [$destOperand, $srcOperand], 
            $instructionSize, $this->services->context->currentRow()));
    }
}