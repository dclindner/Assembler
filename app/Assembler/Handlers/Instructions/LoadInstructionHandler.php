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

/**
 * Load Instruction Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class LoadInstructionHandler implements InstructionHandler
{
    public function __construct(private InstructionServices $services)
    {
    }

    /**
     * Handle Instruction Processing
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     */
    public function handle(OpCode $opcode, array $tokens): void
    {
        // Token layout is expected to be:
        // [ mnemonic, destination, ',', source ]
        // Example: LOAD R0, #5
        // Example: LOAD R0, [R1]

        if (count($tokens) < 4) {
            $this->services->context->error("Instruction '{$opcode->mnemonic}' requires a destination and source operand.\n");

            return;
        }

        $destToken = $tokens[1] ?? null;
        $comma     = $tokens[2] ?? null;
        $srcToken  = $tokens[3] ?? null;

        if ($destToken === null || $comma !== ',' || $srcToken === null) {
            $this->services->context->error("Instruction '{$opcode->mnemonic}' must use the form: dest, source.\n");

            return;
        }

        $registerGroup = RegisterGroupType::BYTEWORD;

        $destination = $this->services->operandParser->parseDestination(
            $destToken,
            $opcode->dmode ?? [],
            $registerGroup
        );

        $source = $this->services->operandParser->parseSource(
            $srcToken,
            $opcode->smode ?? [],
            $registerGroup
        );

        if ($destination->type === OperandType::Unknown) {
            $this->services->context->error("Invalid destination operand for '{$opcode->mnemonic}': {$destToken}\n");

            return;
        }

        if ($source->type === OperandType::Unknown) {
            $this->services->context->error("Invalid source operand for '{$opcode->mnemonic}': {$srcToken}\n");

            return;
        }

        if (! in_array($destination->mode, $opcode->dmode ?? [], true)) {
            $this->services->context->error("Destination addressing mode is not valid for '{$opcode->mnemonic}'.\n");

            return;
        }

        if (! in_array($source->mode, $opcode->smode ?? [], true)) {
            $this->services->context->error("Source addressing mode is not valid for '{$opcode->mnemonic}'.\n");

            return;
        }
        
        $instructionSize = in_array(
            $source->mode,
            [AddressMode::Register, AddressMode::RegisterIndirect],
            true
        )
            ? OpCode::OPCODE_SIZE_ONE
            : OpCode::OPCODE_SIZE_TWO;

        $this->services->context->addInstruction(InstructionFactory::opcode($opcode, [$destination, $source], $instructionSize, $this->services->context->currentRow()));
    }
}