<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;

use function mb_strtoupper;

/**
 * Generic Instruction Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final readonly class GenericInstructionHandler
{
    public function __construct(private InstructionServices $services) {}

    /**
     * Handle Generic Instructions Processing
     *
     * @param  string[]  $tokens
     */
    public function handle(OpCode $opcode, array $tokens, RegisterGroupType $registerGroup = RegisterGroupType::WORD): void
    {
        $currentToken = 1;
        $operands = [];
        $numOfTokens = count($tokens) - 1;

        if (! $this->checkRequiredOperands($opcode, $numOfTokens, $tokens)) {

            return;
        }

        $hasDestination = ! in_array(
            AddressMode::NotApplicable,
            $opcode->dmode,
            true
        );

        $hasSource = ! in_array(
            AddressMode::NotApplicable,
            $opcode->smode,
            true
        );

        $optionalImmediateSource = in_array(
            AddressMode::NotApplicable,
            $opcode->smode,
            true
        ) && in_array(
            AddressMode::Immediate,
            $opcode->smode,
            true
        );

        /*
        * A destination is always the first operand.
        */
        if ($hasDestination) {
            if (! array_key_exists($currentToken, $tokens)) {
                $this->services->context->error("{$opcode->mnemonic} instruction is missing its destination operand.\n");

                return;
            }

            $destinationToken = $tokens[$currentToken];

            if ($numOfTokens > 1) {
                if (($tokens[$currentToken + 1] ?? null) !== ',') {
                    $this->services->context->error("A comma must follow the destination operand '{$destinationToken}'.\n");

                    return;
                }

                $currentToken += 2;
            }

            $destination = $this->services->operandParser->parseDestination(
                $destinationToken,
                $opcode->dmode,
                $registerGroup
            );

            if (
                $destination->type !== OperandType::Register ||
                ! in_array($destination->mode, $opcode->dmode, true)
            ) {
                $this->services->context->error(
                    "{$opcode->mnemonic} instruction destination operand must be a valid register.\n"
                );

                return;
            }

            $operands[] = $destination;
        }

        /*
        * A normal source operand is required when smode does not contain the Address Mode
        * 'NotApplicable'.
        */
        if ($hasSource) {
            if (! array_key_exists($currentToken, $tokens)) {
                $this->services->context->error("{$opcode->mnemonic} instruction is missing its source operand.\n");

                return;
            }

            $source = $this->services->operandParser->parseSource($tokens[$currentToken], $opcode->smode, $registerGroup);

            if ($source->type === OperandType::Unknown) {
                $this->services->context->error(
                    "{$opcode->mnemonic} instruction source operand must be a valid ".($registerGroup === RegisterGroupType::BYTE ? 'byte' : 'word')." register or an immediate value.\n"
                );

                return;
            }

            if (! in_array($source->mode, $opcode->smode, true)) {
                $this->services->context->error(
                    "{$opcode->mnemonic} instruction source operand has an invalid addressing mode.\n"
                );

                return;
            }

            $operands[] = $source;

            $size = $source->type === OperandType::Register
                ? OpCode::OPCODE_SIZE_ONE
                : OpCode::OPCODE_SIZE_TWO;

            $this->services->context->addInstruction(
                InstructionFactory::opcode(
                    $opcode,
                    $operands,
                    $size,
                    $this->services->context->currentRow()));

            return;
        }

        /*
        * Special case for instructions such as increment, decrement, and
        * shifts:
        *
        *   smode = [NotApplicable, Immediate]
        *
        * The immediate operand is optional and, when present, must be
        * between 0 and 15.
        */

        $optionalSourcePresent = $hasDestination
            ? $numOfTokens > 1
            : $numOfTokens > 0;

        if ($optionalImmediateSource && $optionalSourcePresent) {
            $source = $this->services->operandParser->parseSource(
                $tokens[$currentToken],
                [AddressMode::Immediate],
                $registerGroup
            );

            if (
                $source->type === OperandType::Unknown ||
                $source->mode !== AddressMode::Immediate
            ) {
                $this->services->context->error(
                    "{$opcode->mnemonic} instruction source operand must be an immediate value.\n"
                );

                return;
            }

            if (
                ! is_int($source->value) ||
                $source->value < 0 ||
                $source->value > 15
            ) {
                $this->services->context->error(
                    "{$opcode->mnemonic} instruction source operand must be a value between 0 and 15.\n"
                );

                return;
            }

            $operands[] = $source;
        }

        $this->services->context->addInstruction(
            InstructionFactory::opcode(
                $opcode,
                $operands,
                OpCode::OPCODE_SIZE_ONE,
                $this->services->context->currentRow()));
    }

    /**
     * Check Required Operands
     *
     * Validates that the number of tokens is sufficient to support the required Operands.
     * This function returns true if further processing is allowed/required.
     *
     * @param  string[]  $tokens
     */
    private function checkRequiredOperands(OpCode $opcode, int $numOfTokens, array $tokens): bool
    {
        $ocName = mb_strtoupper($opcode->mnemonic);

        if (\array_key_exists(2, $tokens) && $tokens[2] === ',') {
            $numOfTokens -= 1;
        }

        if (is_array($opcode->requiredOperands) && ! in_array($numOfTokens, $opcode->requiredOperands)) {
            $string = '['.implode(', ', $opcode->requiredOperands).']';
            $this->services->context->error("{$ocName} instructions require {$string} operands. Operands found: {$numOfTokens}\n");

            return false;
        }

        if (\is_int($opcode->requiredOperands) && ($numOfTokens !== $opcode->requiredOperands)) {
            $this->services->context->error("{$ocName} instructions require exactly {$opcode->requiredOperands} operands. Operands found: {$numOfTokens}\n");

            return false;
        }

        if ($opcode->requiredOperands === 0) {
            $this->services->context->addInstruction(
                InstructionFactory::opcode(
                    $opcode,
                    [],
                    OpCode::OPCODE_SIZE_ONE,
                    $this->services->context->currentRow()));

            return false;
        }

        return true;
    }
}
