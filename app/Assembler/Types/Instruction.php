<?php

namespace App\Assembler\Types;

class Instruction
{
    public OpCode $opcode;
    public InstructionType $type;

    /** @var Operand[] */
    public array $operands = [];
    public int|null $address;
    public int $size;

    /** @var array<int, int> */
    public array $encoding;

    public function __construct(OpCode $opcode, InstructionType $type, array $operands = [], int $size = 0)
    {
        $this->opcode = $opcode;
        $this->type = $type;
        $this->operands = $operands;
        $this->address = null;
        $this->size = $size;
        $this->encoding = [];
    }

    public function __toString()
    {
        $operandsStr = implode(', ', array_map(fn($op) => (string)$op, $this->operands));
        $encoding = \implode(" ", array_map(fn($value) => sprintf("%04x", $value), $this->encoding));
        return "Instruction(type: {$this->type->name}, {$this->opcode},  operands: [{$operandsStr}], address: 0x" . dechex($this->address) . ", size: {$this->size}, encoding: {$encoding})";
    }
}