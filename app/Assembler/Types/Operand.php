<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use App\Interpreter\Types\Expression;

/**
 * Operand -
 * Container for assembly instruction parameter values.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class Operand
{
    public function __construct(public OperandType $type, public Label|Expression|RegisterType|string|int $value, public AddressMode $mode = AddressMode::NotApplicable)
    {
    }

    /**
     * @phpstan-assert-if-true =Label $this->value
     */
    public function isLabel(): bool
    {
        return $this->type === OperandType::Label;
    }

    /**
     * @phpstan-assert-if-true =RegisterType $this->value
     */
    public function isRegister(): bool
    {
        return $this->type === OperandType::Register;
    }

    /**
     * @phpstan-assert-if-true =string $this->value
     */
    public function isString(): bool
    {
        return $this->type === OperandType::String;
    }

    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isNumber(): bool
    {
        return $this->type === OperandType::Number || $this->isData();
    }

    /**
     * @phpstan-assert-if-true =Expression $this->value
     */
    public function isExpression(): bool
    {
        return $this->type === OperandType::Expression;
    }

    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isData(): bool
    {
        return $this->type === OperandType::DataByte || $this->type === OperandType::DataWord;
    }

    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isDataWord(): bool
    {
        return $this->type === OperandType::DataWord;
    }

    /**
     * @phpstan-assert-if-true =string $this->value
     */
    public function isDataString(): bool
    {
        return $this->type === OperandType::DataString;
    }

    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isDataByte(): bool
    {
        return $this->type === OperandType::DataByte;
    }

    /**
     * @phpstan-assert-if-true =Label $this->value
     */
    // public function isLabelIndirect(): bool
    // {
    //     return $this->type === OperandType::LabelIndirect;
    // }

    /**
     * @phpstan-assert-if-true =Label $this->value
     */
    public function isDataLabel(): bool
    {
        return $this->type === OperandType::DataLabel;
    }

    public function isImmediate(): bool
    {
        return $this->mode === AddressMode::Immediate;
    }

    public function isRegisterIndirect(): bool
    {
        return $this->mode === AddressMode::RegisterIndirect;
    }

    public function isRegister2Register(): bool
    {
        return $this->mode === AddressMode::Register;
    }

    public function isMemoryDirect(): bool
    {
        return $this->mode === AddressMode::MemoryDirect;
    }

    public function __toString()
    {
        $value = match (true) {
            is_string($this->value) => "'" . $this->value . "'",
            is_numeric($this->value) => "0x" . dechex($this->value),
            $this->isRegister() => (string) "RegisterType::" . $this->value->value,
            $this->isLabel() => (string) $this->value,
            $this->isExpression() => (string) $this->value,
            /** @phpstan-ignore-next-line */
            default => $this->value->__toString(),
        };

        return "Operand(type: {$this->type->name}, mode: {$this->mode->name}, value: {$value})";
    }
}