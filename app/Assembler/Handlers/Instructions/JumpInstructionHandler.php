<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Contracts\InstructionHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\OperandType;

/**
 * Jump Instruction Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final readonly class JumpInstructionHandler implements InstructionHandler
{
    public function __construct(private InstructionServices $services) {}

    /**
     * Handle Instruction Processing
     *
     * @param  string[]  $tokens
     */
    public function handle(OpCode $opcode, array $tokens): void
    {
        if (count($tokens) !== 2) {
            $this->services->context->error("JMP instructions requires exactly one operand.\n");

            return;
        }

        $source = $this->services->operandParser->parseSource(
            $tokens[1],
            $opcode->smode ?? [],
        );

        if ($source->type !== OperandType::Number && $source->type !== OperandType::Label) {
            if ($source->type !== OperandType::Text) {
                $this->services->context->error("JMP instructions require an immediate value or reference to a resolvable label as the source operand.\n");

                return;
            }
        }

        $this->services->context->addInstruction(InstructionFactory::opcode($opcode, [$source], OpCode::OPCODE_SIZE_TWO, $this->services->context->currentRow()));
    }
}
