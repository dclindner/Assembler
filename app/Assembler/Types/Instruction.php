<?php

namespace App\Assembler\Types;

class Instruction
{
    public OpCode $opcode;

    /** @var Operand[] */
    public array $operands = [];

    public int|null $address;
    public int $encoding;
    public int $size;

    public function __construct(OpCode $opcode, array $operands = [], int $size = 0)
    {
        $this->opcode = $opcode;
        $this->operands = $operands;
        $this->address = null;
        $this->size = $size;
    }

    public function __toString()
    {
        $operandsStr = implode(', ', array_map(fn($op) => (string)$op, $this->operands));
        return "Instruction({$this->opcode}, operands: [{$operandsStr}], address: {$this->address}, size: {$this->size})";
    }
}