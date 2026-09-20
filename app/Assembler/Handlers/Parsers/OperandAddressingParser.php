<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Parsers;

use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;
use App\Assembler\Types\RegisterType;

/**
 * Operand Addressing Parser
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class OperandAddressingParser
{
    /**
     * Is Immediate Prefix
     * Determines if the current token is preceded by an immediate value.
     *
     * @param string $token
     * @return boolean
     */
    public function isImmediatePrefix(string $token): bool
    {
        return str_starts_with($token, '#');
    }

    /**
     * Is Indirect
     *
     * @param string $token
     * @return boolean
     */
    public function isIndirect(string $token): bool
    {
        return str_starts_with($token, '[') && str_ends_with($token, ']');
    }

    /**
     * Is Expression
     *
     * @param string $token
     * @return boolean
     */
    public function isExpression(string $token): bool
    {
        return str_starts_with($token, '(') && str_ends_with($token, ')');
    }

    /**
     * Parse Indirect
     *
     * @param string $token
     * @param AddressMode[] $validModes
     * @param RegisterGroupType $registerGroup
     * @param OperandLiteralParser $literalParser
     * @param OperandValidator $validator
     * @return Operand
     */
    public function parseIndirect(
        string $token,
        array $validModes,
        RegisterGroupType $registerGroup,
        OperandLiteralParser $literalParser,
        OperandValidator $validator
    ): Operand {
        $innerToken = trim($token, '[]');

        $immediate = $literalParser->parseImmediate($innerToken);

        if (in_array($immediate->type, [OperandType::Number, OperandType::Label, OperandType::Expression], true)) {
            $immediate->mode = AddressMode::MemoryDirect;

            if ($validator->allowsMode($immediate, [AddressMode::MemoryDirect], $validModes)) {
                return $immediate;
            }
        }

        if (RegisterType::validRegisterStringForType($innerToken, $registerGroup)) {
            $register = $validator->parseRegister($innerToken, $registerGroup);

            if ($register->type === OperandType::Register) {
                $register->mode = AddressMode::RegisterIndirect;

                if ($validator->allowsMode($register, [AddressMode::RegisterIndirect], $validModes)) {
                    return new Operand(OperandType::Register, $register->value, AddressMode::RegisterIndirect);
                }
            }
        }

        return new Operand(OperandType::Unknown, 0, AddressMode::RegisterIndirect);
    }

    /**
     * Parse Indexed Register
     *
     * @param string $token
     * @param RegisterGroupType $registerGroup
     * @param OperandValidator $validator
     * @return Operand|Operand[]
     */
    public function parseIndexedRegister(
        string $token,
        RegisterGroupType $registerGroup,
        OperandValidator $validator
    ): Operand|array {
        if (!$this->isIndirect($token) || !str_contains($token, '+')) {
            return new Operand(OperandType::Unknown, 0, AddressMode::RegisterIndirect);
        }

        $innerToken = trim($token, '[]');
        [$regPart, $offsetPart] = array_map('trim', explode('+', $innerToken, 2));

        $registerOperand = $validator->parseRegister($regPart, $registerGroup);

        if ($registerOperand->type !== OperandType::Register) {
            return new Operand(OperandType::Unknown, 0, AddressMode::RegisterIndirect);
        }

        $offsetOperand = $this->parseIndexOffset($offsetPart, $validator);

        if ($offsetOperand->type !== OperandType::Register) {
            return new Operand(OperandType::Unknown, 0, AddressMode::RegisterIndirect);
        }

        $registerOperand->mode = AddressMode::RegisterIndirect;

        return [$registerOperand, $offsetOperand];
    }

    /**
     * Parse Index Offset
     *
     * @param string $token
     * @param OperandValidator $validator
     * @return Operand
     */
    private function parseIndexOffset(string $token, OperandValidator $validator): Operand
    {
        if (!str_starts_with($token, 'Ix')) {
            return new Operand(OperandType::Unknown, 0, AddressMode::Register);
        }

        return $validator->parseRegister($token, RegisterGroupType::WORD);
    }
}