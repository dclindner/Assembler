<?php

namespace App\Assembler\Types;

class OpCode
{
    public string $mnemonic;
    public int $code;
    public array $dreg;
    public array $sreg;
    public ?string $handler;

    const OPCODE_SIZE_ONE = 1;
    const OPCODE_SIZE_TWO = 2;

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
            'jeq' => [
                'code' => 0x01,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jlt' => [
                'code' => 0x02,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jge' => [
                'code' => 0x03,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jneg' => [
                'code' => 0x04,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJmp'
            ],
            'jovf' => [
                'code' => 0x05,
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
                'code' => 0x11,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleInc'
            ],
            'dec' => [
                'code' => 0x12,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleDec'
            ],
            'and' => [
                'code' => 0x13,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handleAnd'
            ],
            'or' => [
                'code' => 0x14,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handleOr'
            ],
            'xor' => [
                'code' => 0x15,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handleXor'
            ],
            'not' => [
                'code' => 0x16,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleNot'
            ],
            'rol' => [
                'code' => 0x17,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleRol'
            ],
            'ror' => [
                'code' => 0x18,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleRor'
            ],
            'shl' => [
                'code' => 0x19,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleShl'
            ],
            'shr' => [
                'code' => 0x1a,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleShr'
            ],
            'cmp' => [
                'code' => 0x1b,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register],
                'handler' => 'handleCmp'
            ],
            'clc' => [
                'code' => 0x1c,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleClc'
            ],
            'stc' => [
                'code' => 0x1d,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleStc'
            ],
            'push' => [
                'code' => 0x1e,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'handler' => 'handlePush'
            ],
            'pop' => [
                'code' => 0x1f,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handlePop'
            ],'jsr' => [
                'code' => 0x20,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'handler' => 'handleJsr'
            ],
            'rsr' => [
                'code' => 0x21,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'handler' => 'handleRsr'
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