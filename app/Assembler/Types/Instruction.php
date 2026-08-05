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

    /** @var array<int,int> */
    public array $encoding;
    // Source Line
    public int $line;

    /**
     * Constructor
     *
     * @param OpCode $opcode
     * @param InstructionType $type
     * @param Operand[] $operands
     * @param integer $size
     * @param integer $line
     */
    public function __construct(OpCode $opcode, InstructionType $type, array $operands = [], int $size = 0, int $line = 1)
    {
        $this->opcode = $opcode;
        $this->type = $type;
        $this->operands = $operands;
        $this->address = null;
        $this->size = $size;
        $this->encoding = [];
        $this->line = $line;
    }

    public function __toString()
    {
        $operandsStr = implode(",\n\t\t", array_map(fn($op) => (string)$op, $this->operands));
        \strlen($operandsStr) === 0 ?: $operandsStr = "\n\t\t" . $operandsStr . "\n\t";
        $encoding = \implode(" ", array_map(fn($value) => $this->type === InstructionType::DATA ? sprintf("0x%02x", $value) : sprintf("0x%04x", $value), $this->encoding));
        return "Instruction(\n\ttype: {$this->type->name},\n\tline: {$this->line},\n\t{$this->opcode},\n\toperands: [{$operandsStr}],\n\taddress: " . sprintf("0x%04x", $this->address) . ", size: {$this->size}, encoding: {$encoding}\n)";
    }
}