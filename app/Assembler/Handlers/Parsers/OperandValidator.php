<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Parsers;

use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\RegisterGroupType;
use App\Assembler\Types\RegisterType;

final class OperandValidator
{
    public function parseRegister(string $token, RegisterGroupType $registerGroup): Operand
    {
        if (RegisterType::validRegisterStringForType($token, $registerGroup)) {
            $register = RegisterType::from($token);

            return new Operand(OperandType::Register, $register, AddressMode::Register);
        }

        return new Operand(OperandType::Unknown, 0, AddressMode::Register);
    }

    /**
     * Undocumented function
     *
     * @param Operand $operand
     * @param AddressMode[] $requiredModes
     * @param AddressMode[] $validModes
     * @return boolean
     */
    public function allowsMode(Operand $operand, array $requiredModes, array $validModes): bool
    {
        if ($operand->type === OperandType::Unknown) {
            return false;
        }

        foreach ($requiredModes as $configuredMode) {
            if (!in_array($configuredMode, $validModes, true)) {
                return false;
            }
        }

        return in_array($operand->mode, $validModes, true);
    }
}