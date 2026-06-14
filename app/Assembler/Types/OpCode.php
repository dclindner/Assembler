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
    /** @var array<AddressModes> $modes */
    public array $modes;
    public int $code;
    /** @var array<OperandType> $dreg */
    public array $dreg;
    public ?int $dcode;
    /** @var array<OperandType> $sreg */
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
        $this->modes = [];
        $this->handler = null;
        
        // Initialize register modes
        $this->dreg = [OperandType::NotApplicable];
        $this->dcode = null;
        $this->sreg = [OperandType::NotApplicable];
        $this->scode = null;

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

    /**
     * Returns an Opcode given a Mnemonic
     *
     * @param string $mnemonic
     * @return self|null
     */
    public static function fromMnemonic(string $mnemonic): ?self
    {
        $mapping = [
            'jmp' => [
                'code' => 0x00,
                'modes' => [AddressModes::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jeq' => [
                'code' => 0x01,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jlt' => [
                'code' => 0x02,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jge' => [
                'code' => 0x03,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jneg' => [
                'code' => 0x04,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jovf' => [
                'code' => 0x05,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jc' => [
                'code' => 0x06,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'load' => [
                'code' => 0x08,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::Register],
                'sreg' => [
                            OperandType::Register, OperandType::Immediate,
                            OperandType::MemoryDirect, OperandType::RegisterIndirect,
                            OperandType::Label, OperandType::LabelIndirect
                        ],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleLoad'
            ],
            'loadi' => [
                'code' => 0x09,
                'modes' => [AddressModes::RegisterIndirect], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::RegisterIndirect],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleLoadIndexed'
            ],
            'store' => [
                'code' => 0x0a,
                'modes' => [AddressModes::MemoryDirect, AddressModes::RegisterIndirect],
                'dreg' => [OperandType::MemoryDirect, OperandType::RegisterIndirect],
                'sreg' => [OperandType::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleStore'
            ],
            'swap' => [
                'code' => 0x0c,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'add' => [
                'code' => 0x0d,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'swap' => true,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'sub' => [
                'code' => 0x0e,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'swap' => true,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'inc' => [
                'code' => 0x11,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'dec' => [
                'code' => 0x12,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'and' => [
                'code' => 0x13,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'or' => [
                'code' => 0x14,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'xor' => [
                'code' => 0x15,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'not' => [
                'code' => 0x16,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rol' => [
                'code' => 0x17,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'ror' => [
                'code' => 0x18,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shl' => [
                'code' => 0x19,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shr' => [
                'code' => 0x1a,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'cmp' => [
                'code' => 0x1b,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register],
                'swap' => false,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'clc' => [
                'code' => 0x1c,
                'modes' => [AddressModes::NotApplicable], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'stc' => [
                'code' => 0x1d,
                'modes' => [AddressModes::NotApplicable], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'push' => [
                'code' => 0x1e,
                'modes' => [AddressModes::Immediate, AddressModes::Register], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'pop' => [
                'code' => 0x1f,
                'modes' => [AddressModes::Register], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Register],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'jsr' => [
                'code' => 0x20,
                'modes' => [AddressModes::Immediate], 
                'dreg' => [OperandType::NotApplicable],
                'dcode' => 6,
                'sreg' => [OperandType::Immediate],
                'scode' => 15,
                'swap' => false,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rsr' => [
                'code' => 0x21,
                'modes' => [AddressModes::NotApplicable], 
                'dreg' => [OperandType::NotApplicable],
                'dcode' => 15,
                'sreg' => [OperandType::NotApplicable],
                'scode' => 6,
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'nop' => [
                'code' => 0x3e,
                'modes' => [AddressModes::NotApplicable], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'halt' => [
                'code' => 0x3f,
                'modes' => [AddressModes::NotApplicable], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'swap' => false,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
        ];

        if (isset($mapping[$mnemonic])) {
            $opcode = new self($mnemonic);
            $opcode->code = $mapping[$mnemonic]['code'];
            $opcode->modes = $mapping[$mnemonic]['modes'];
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

    // OPCODE DEFINITIONS

    public const FETCH = 0x00;
    public const JMP = 0x00;
    public const JEQ = 0x01;
    public const JLT = 0x02;
    public const JGE = 0x03;
    public const JNEG = 0x04;
    public const JOVF = 0x05;
    public const JC = 0x06;
    public const JZ = 0x07;

    public const LOAD = 0x08;
    public const LOADI = 0x09;
    public const STORE = 0x0a;
    public const SWAP = 0x0c;

    public const ADD = 0x0d;
    public const SUB = 0x0e;
    public const INC = 0x11;
    public const DEC = 0x12;
    public const AND = 0x13;
    public const OR = 0x14;
    public const XOR = 0x15;
    public const NOT = 0x16;
    public const ROL = 0x17;
    public const ROR = 0x18;
    public const SHL = 0x19;
    public const SHR = 0x1a;
    public const CMP = 0x1b;
    public const CLC = 0x1c;
    public const STC = 0x1d;

    public const PUSH = 0x1e;
    public const POP = 0x1f;
    public const JSR = 0x20;
    public const RSR = 0x21;
    public const NOP = 0x3e;
    public const HALT = 0x3f;
}