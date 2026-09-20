<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\CommaLocale;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;

/**
 * Indexed Instruction Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class IndexedInstructionHandler
{
    public function __construct(private InstructionServices $services)
    {
    }

    /**
     * Handle Indexed Instruction Processing
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     */
    public function handle(OpCode $opcode, array $tokens, CommaLocale $commaLocation,
        RegisterGroupType $registerGroup = RegisterGroupType::WORD): void
    {
        $ocName = strtoupper($opcode->mnemonic);

        if (count($tokens) !== 4 || ($tokens[2] ?? null) !== ',') {
            $this->services->context->error(
                "{$ocName} requires two operands separated by a comma.\n"
            );

            return;
        }

        if ($commaLocation === CommaLocale::REGISTER) {
            // LOADI register, [word-register + index-register]
            $register = $this->services->operandParser->parseRegister(
                $tokens[1],
                $registerGroup
            );

            $indexed = $this->services->operandParser->parseIndexedRegister(
                $tokens[3],
                RegisterGroupType::WORD
            );

            if ($register->type !== OperandType::Register) {
                $this->services->context->error(
                    "{$ocName} requires the form: register, [base + index].\n"
                );

                return;
            }

            if (! is_array($indexed) || count($indexed) !== 2) {
                $this->services->context->error(
                    "{$ocName} requires the form: register, [base + index].\n"
                );
                return;
            }

            $operands = [$register, ...$indexed];
        } else {
            // STOREI [word-register + index-register], register
            $indexed = $this->services->operandParser->parseIndexedRegister(
                $tokens[1],
                RegisterGroupType::WORD
            );

            $register = $this->services->operandParser->parseRegister(
                $tokens[3],
                $registerGroup
            );

            if (! is_array($indexed) || count($indexed) !== 2) {
                $this->services->context->error(
                    "{$ocName} requires the form: [base + index], register.\n"
                );
                
                return;
            }

            if ($register->type !== OperandType::Register) {
                $this->services->context->error(
                    "{$ocName} requires the form: [base + index], register.\n"
                );
                
                return;
            }

            $operands = [...$indexed, $register];
        }

        $this->services->context->addInstruction(InstructionFactory::opcode($opcode, $operands, 
            OpCode::OPCODE_SIZE_ONE, $this->services->context->currentRow()));
    }
}