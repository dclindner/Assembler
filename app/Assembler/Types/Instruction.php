<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use function mb_strlen;

final class Instruction
{
    public OpCode|Directive $opcode;

    public InstructionType $type;

    /** @var Operand[] */
    public array $operands = [];

    public ?int $address;

    public int $size;

    /** @var int[] */
    public array $encoding;

    // Source Line
    public int $line;

    /**
     * @param  Operand[]  $operands
     */
    public function __construct(OpCode|Directive $opcode, InstructionType $type, array $operands = [], int $size = 0, int $line = 1, ?int $address = null)
    {
        $this->opcode = $opcode;
        $this->type = $type;
        $this->operands = $operands;
        $this->address = $address;
        $this->size = $size;
        $this->encoding = [];
        $this->line = $line;
    }

    public function __toString()
    {
        if ($this->isDirective() || $this->isData()) {
            $opcode_string = "Directive('{$this->opcode->value}')";
        } else {
            $opcode_string = (string) $this->opcode;
        }

        $operandsStr = implode(",\n\t\t", array_map(fn (Operand $op) => (string) $op, $this->operands));
        mb_strlen($operandsStr) === 0 ?: $operandsStr = "\n\t\t".$operandsStr."\n\t";
        $encoding = \implode(' ', array_map(fn (int $value) => $this->type === InstructionType::DATA ? sprintf('0x%02x', $value) : sprintf('0x%04x', $value), $this->encoding));

        return "Instruction(\n\ttype: {$this->type->name},\n\tline: {$this->line},\n\t{$opcode_string},\n\toperands: [{$operandsStr}],\n\taddress: ".sprintf('0x%04x', $this->address).", size: {$this->size}, encoding: {$encoding}\n)";
    }

    /**
     * @phpstan-assert-if-true OpCode $this->opcode
     */
    public function isInstruction(): bool
    {
        return $this->type === InstructionType::INSTRUCTION;
    }

    /**
     * @phpstan-assert-if-true Directive $this->opcode
     */
    public function isDirective(): bool
    {
        return $this->type === InstructionType::DIRECTIVE;
    }

    /**
     * @phpstan-assert-if-true Directive $this->opcode
     */
    public function isData(): bool
    {
        return $this->type === InstructionType::DATA;
    }
}
