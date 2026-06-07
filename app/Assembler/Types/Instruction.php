<?php

namespace App\Assembler\Types;

class Instruction
{
    public OpCode $opcode;
    public InstructionType $type;

    /** @var Operand[] */
    public array $operands = [];

    public int|null $address;
    public int $encoding;
    public int $size;

    public function __construct(OpCode $opcode, InstructionType $type, array $operands = [], int $size = 0)
    {
        $this->opcode = $opcode;
        $this->type = $type;
        $this->operands = $operands;
        $this->address = null;
        $this->size = $size;
    }

    public function __toString()
    {
        $operandsStr = implode(', ', array_map(fn($op) => (string)$op, $this->operands));
        return "Instruction(type: {$this->type->name}, {$this->opcode},  operands: [{$operandsStr}], address: 0x" . dechex($this->address) . ", size: {$this->size})";
    }
}