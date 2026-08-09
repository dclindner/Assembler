<?php

namespace App\Assembler\Types;

class Operand
{
    public Label|string|int $value;
    public OperandType $type;

    public function __construct(OperandType $type, Label|string|int $value)
    {
        $this->type = $type;
        $this->value = $value;
    }

    /**
     * @phpstan-assert-if-true =Label $this->value
     */
    public function isLabel(): bool
    {
        return $this->type === OperandType::Label;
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
    public function isLabelIndirect(): bool
    {
        return $this->type === OperandType::LabelIndirect;
    }

    /**
     * @phpstan-assert-if-true =Label $this->value
     */
    public function isDataLabel(): bool
    {
        return $this->type === OperandType::DataLabel;
    }
    
    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isImmediate(): bool
    {
        return $this->type === OperandType::Immediate;
    }
    
    /**
     * @phpstan-assert-if-true =string $this->value
     */
    public function isRegisterIndirect(): bool
    {
        return $this->type === OperandType::RegisterIndirect;
    }
    
    /**
     * @phpstan-assert-if-true =string $this->value
     */
    public function isRegister(): bool
    {
        return $this->type === OperandType::Register;
    }
    
    /**
     * @phpstan-assert-if-true =int $this->value
     */
    public function isMemoryDirect(): bool
    {
        return $this->type === OperandType::MemoryDirect;
    }

    public function __toString()
    {
        return "Operand(type: {$this->type->name}, value: " . (is_string($this->value) ? "'" . $this->value . "'" : (is_numeric($this->value) ? "0x" . dechex($this->value) : $this->value->__toString())) . ")";
    }
}