<?php

namespace App\Assembler\Types;

class OpCode
{
    public string $mnemonic;
    public int $code;
    public AddressModes $dreg;
    public array $sreg;
    public ?string $handler;

    public function __construct(string $mnemonic)
    {
        // The mnemonic is the human-readable name of the instruction, e.g., "MOV", "ADD", etc.
        $this->mnemonic = $mnemonic;
        $this->handler = null;
        
        // Initialize register modes
        $this->dreg = AddressModes::NotApplicable;
        $this->sreg[] = AddressModes::NotApplicable;

        // The code is the numeric representation of the instruction, which will be used in the machine code output.
        $this->code = 0; // This should be set based on the actual instruction set architecture.
    }

    public function __toString()
    {
        $modes = implode(', ', array_map(fn($mode) => $mode->name, $this->sreg));
        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dreg: {$this->dreg->name}, sreg: {$modes})";
    }

    public static function fromMnemonic(string $mnemonic): ?self
    {
        $mapping = [
            'jmp' => [
                'code' => 0x00,
                'dreg' => AddressModes::NotApplicable,
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jc' => [
                'code' => 0x06,
                'dreg' => AddressModes::NotApplicable,
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'load' => [
                'code' => 0x08,
                'dreg' => AddressModes::Register,
                'sreg' => [AddressModes::Register, AddressModes::Immediate, AddressModes::MemoryIndirect, AddressModes::RegisterIndirect]
            ],
            'store' => [
                'code' => 0x0d,
                'dreg' => AddressModes::NotApplicable,
                'sreg' => [AddressModes::MemoryIndirect]
            ],
            'add' => [
                'code' => 0x0d,
                'dreg' => AddressModes::Register,
                'sreg' => [AddressModes::Register, AddressModes::Immediate]
            ],
            'sub' => [
                'code' => 0x0e,
                'dreg' => AddressModes::Register,
                'sreg' => [AddressModes::Register, AddressModes::Immediate]
            ],
            'inc' => [
                'code' => 0x0e,
                'dreg' => AddressModes::Register,
                'sreg' => [AddressModes::NotApplicable]
            ],
            'nop' => [
                'code' => 0x3e,
                'dreg' => AddressModes::NotApplicable,
                'sreg' => [AddressModes::NotApplicable]
            ],
            'halt' => [
                'code' => 0x3f,
                'dreg' => AddressModes::NotApplicable,
                'sreg' => [AddressModes::NotApplicable]
            ],
        ];

        if (isset($mapping[$mnemonic])) {
            $opcode = new self($mnemonic);
            $opcode->code = $mapping[$mnemonic]['code'];
            $opcode->dreg = $mapping[$mnemonic]['dreg'];
            $opcode->sreg = $mapping[$mnemonic]['sreg'];
            $opcode->handler = $mapping[$mnemonic]['handler'] ?? null;
            return $opcode;
        }

        return null; // Return null if the mnemonic is not recognized
    }
}