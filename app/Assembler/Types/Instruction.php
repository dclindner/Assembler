<?php

namespace App\Assembler\Types;

class Instruction
{
    public OpCode $opcode;

    /** @var Operand[] */
    public array $operands = [];

    public function __construct(OpCode $opcode, array $operands = [])
    {
        $this->opcode = $opcode;
        $this->operands = $operands;
    }

    public function __toString()
    {
        $operandsStr = implode(', ', array_map(fn($op) => (string)$op, $this->operands));
        return "Instruction(opcode: {$this->opcode}, operands: [{$operandsStr}])";
    }
}