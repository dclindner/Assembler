<?php

namespace App\Assembler\Types;

/**
 * OpCode Class
 * This class defines all assembly instructions and their respective machine code.  
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class OpCode
{
    public string $mnemonic;
    public int $code;
    public array $dreg;
    public ?int $dcode;
    public array $sreg;
    public ?int $scode;
    public bool $swap;
    public ?int $requiredOperands;
    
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

        $this->swap = false;

        $this->requiredOperands = 0;

        // The code is the numeric representation of the instruction, which will be used in the machine code output.
        $this->code = 0;
    }

    public function __toString()
    {
        $srcModes = implode(', ', array_map(fn($mode) => $mode->name, $this->sreg));
        $destModes = implode(', ', array_map(fn($mode) => $mode->name, $this->dreg));
        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dreg: [{$destModes}], sreg: [{$srcModes}], requiredOperands: {$this->requiredOperands})";
    }

    public static function fromMnemonic(string $mnemonic): ?self
    {
        $mapping = [
            'jmp' => [
                'code' => 0x00,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jeq' => [
                'code' => 0x01,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jlt' => [
                'code' => 0x02,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jge' => [
                'code' => 0x03,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jneg' => [
                'code' => 0x04,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jovf' => [
                'code' => 0x05,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jc' => [
                'code' => 0x06,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'load' => [
                'code' => 0x08,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate, AddressModes::MemoryDirect, AddressModes::RegisterIndirect],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleLoad'
            ],
            'loadi' => [
                'code' => 0x09,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::RegisterIndirect],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleLoadIndexed'
            ],
            'store' => [
                'code' => 0x0a,
                'dreg' => [AddressModes::MemoryDirect],
                'sreg' => [AddressModes::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleStore'
            ],
            'swap' => [
                'code' => 0x0c,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'add' => [
                'code' => 0x0d,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'swap' => true,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'sub' => [
                'code' => 0x0e,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'swap' => true,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'inc' => [
                'code' => 0x11,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'dec' => [
                'code' => 0x12,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'and' => [
                'code' => 0x13,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'or' => [
                'code' => 0x14,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'xor' => [
                'code' => 0x15,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'not' => [
                'code' => 0x16,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rol' => [
                'code' => 0x17,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'ror' => [
                'code' => 0x18,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shl' => [
                'code' => 0x19,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shr' => [
                'code' => 0x1a,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'cmp' => [
                'code' => 0x1b,
                'dreg' => [AddressModes::Register],
                'sreg' => [AddressModes::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'clc' => [
                'code' => 0x1c,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'stc' => [
                'code' => 0x1d,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'push' => [
                'code' => 0x1e,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Register, AddressModes::Immediate],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'pop' => [
                'code' => 0x1f,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::Register],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'jsr' => [
                'code' => 0x20,
                'dreg' => [AddressModes::NotApplicable],
                'dcode' => 6,
                'sreg' => [AddressModes::Immediate],
                'scode' => 15,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rsr' => [
                'code' => 0x21,
                'dreg' => [AddressModes::NotApplicable],
                'dcode' => 15,
                'sreg' => [AddressModes::NotApplicable],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'nop' => [
                'code' => 0x3e,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'halt' => [
                'code' => 0x3f,
                'dreg' => [AddressModes::NotApplicable],
                'sreg' => [AddressModes::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
        ];

        if (isset($mapping[$mnemonic])) {
            $opcode = new self($mnemonic);
            $opcode->code = $mapping[$mnemonic]['code'];
            $opcode->dreg = $mapping[$mnemonic]['dreg'];
            $opcode->dcode = $mapping[$mnemonic]['dcode'] ?? null;
            $opcode->sreg = $mapping[$mnemonic]['sreg'];
            $opcode->scode = $mapping[$mnemonic]['scode'] ?? null;
            $opcode->swap = $mapping[$mnemonic]['swap'];
            $opcode->requiredOperands = $mapping[$mnemonic]['requiredOperands'] ?? 0;
            $opcode->handler = $mapping[$mnemonic]['handler'] ?? null;

            return $opcode;
        }

        return null; // Return null if the mnemonic is not recognized
    }
}