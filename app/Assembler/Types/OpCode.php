<?php

namespace App\Assembler\Types;

class OpCode
{
    public string $mnemonic;
    public int $code;
    public array $dreg;
    public array $sreg;
    public ?string $handler;

    public function __construct(string $mnemonic)
    {
        // The mnemonic is the human-readable name of the instruction, e.g., "load", "add", etc.
        $this->mnemonic = $mnemonic;
        $this->handler = null;
        
        // Initialize register modes
        $this->dreg = [AddressModes::NotApplicable];
        $this->sreg = [AddressModes::NotApplicable];

        // The code is the numeric representation of the instruction, which will be used in the machine code output.
        $this->code = 0;
    }

    public function __toString()
    {
        $srcModes = implode(', ', array_map(fn($mode) => $mode->name, $this->sreg));
        $destModes = implode(', ', array_map(fn($mode) => $mode->name, $this->dreg));
        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dreg: {$destModes}, sreg: {$srcModes})";
    }

    public static function fromMnemonic(string $mnemonic): ?self
    {
        $mapping = [
            'jmp' => [
                'code' => 0x00,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jc' => [
                'code' => 0x06,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'load' => [
                'code' => 0x08,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate, AddressModes::MemoryIndirect, AddressModes::RegisterIndirect],
                'handler' => 'handleLoad'
            ],
            'loadi' => [
                'code' => 0x09,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::RegisterIndirect],
                'handler' => 'handleLoadIndexed'
            ],
            'store' => [
                'code' => 0x0d,
                'dreg' => [AddressModes::MemoryIndirect],
                'sreg' => [AddressModes::Register],
                'handler' => 'handleStore'
            ],
            'add' => [
                'code' => 0x0d,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handleAdd'
            ],
            'sub' => [
                'code' => 0x0e,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handleSub'
            ],
            'inc' => [
                'code' => 0x0e,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleInc'
            ],
            'nop' => [
                'code' => 0x3e,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleNop'
            ],
            'halt' => [
                'code' => 0x3f,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleHalt'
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