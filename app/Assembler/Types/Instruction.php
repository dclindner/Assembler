<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use Stringable;

use function mb_strlen;

/**
 * Instruction
 *
 * @copyright 2026 All Rights Reserved.
 */
final class Instruction implements Stringable
{
    /** @var int[] */
    public array $encoding;

    /**
     * @param  Operand[]  $operands
     */
    public function __construct(
        public OpCode|Directive $opcode,
        public InstructionType $type,
        public array $operands = [],
        public int $size = 0,
        public int $line = 1,
        public ?int $address = null
    ) {
        $this->encoding = [];
    }

    /** @codeCoverageIgnore */
    public function __toString(): string
    {
        if ($this->isDirective() || $this->isData()) {
            $opcode_string = "Directive('{$this->opcode->value}')";
        } else {
            $opcode_string = (string) $this->opcode;
        }

        $operandsStr = implode(",\n\t\t", array_map(fn (Operand $op) => (string) $op, $this->operands));
        mb_strlen($operandsStr) === 0 ?: $operandsStr = "\n\t\t".$operandsStr."\n\t";
        $encoding = \implode(' ', array_map(fn (int $value): string => $this->type === InstructionType::DATA ? sprintf('0x%02x', $value) : sprintf('0x%04x', $value), $this->encoding));

        return "Instruction(\n\ttype: {$this->type->name},\n\tline: {$this->line},\n\t{$opcode_string},\n\toperands: [{$operandsStr}],\n\taddress: ".sprintf('0x%04x', $this->address).", size: {$this->size}, encoding: [{$encoding}]\n)";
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
