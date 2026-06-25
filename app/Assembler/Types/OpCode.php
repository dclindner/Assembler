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

    /** @var array<AddressMode> $modes */
    public array $modes;
    
    public int $code;
    
    /** @var array<OperandType> $dreg */
    public array $dreg;
    
    public ?int $dcode;
    
    /** @var array<OperandType> $sreg */
    public array $sreg;
    
    public ?int $scode;
    
    public bool $embed;

    /** @var integer|array<int,int>|null */
    public int|array|null $requiredOperands;
    
    public ?string $handler;

    const OPCODE_SIZE_ONE = 2;
    const OPCODE_SIZE_TWO = 4;

    // NOTE: The Instruction encodes the mode of the NO_JUMP / NO_NOT_JUMP condition, as defined in ControlWords.
    private const NO_JUMP = 0b00;
    private const NO_NOT_JUMP = 0b10;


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
        $this->embed = false;

        $this->requiredOperands = 0;

        // The code is the numeric representation of the instruction, which will be used in the machine code output.
        $this->code = 0;
    }

    public function __toString()
    {
        $srcModes = implode(', ', array_map(fn($mode) => $mode->name, $this->sreg));
        $destModes = implode(', ', array_map(fn($mode) => $mode->name, $this->dreg));
        $requiredOperands = \is_array($this->requiredOperands) ? \implode(", ", $this->requiredOperands) : $this->requiredOperands;

        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dreg: [{$destModes}], sreg: [{$srcModes}], requiredOperands: {$requiredOperands}, )";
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
                'code' => self::JMP,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jeq' => [
                'code' => self::JEQ,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jne' => [
                'code' => self::JEQ | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect],     // Creates a NOT condition for the JEQ test.
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jlt' => [
                'code' => self::JLT,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jge' => [
                'code' => self::JLT | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jgt' => [
                'code' => self::JGT,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jle' => [
                'code' => self::JGT | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jneg' => [
                'code' => self::JNEG,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jpos' => [
                'code' => self::JNEG | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jovf' => [
                'code' => self::JOVF,
                'modes' => [AddressMode::RegisterIndirect],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jno' => [
                'code' => self::JOVF | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jc' => [
                'code' => self::JC,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jnc' => [
                'code' => self::JC | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jb' => [
                'code' => self::JC,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jnb' => [
                'code' => self::JC | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jz' => [
                'code' => self::JZ,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'jnz' => [
                'code' => self::JZ | (self::NO_NOT_JUMP << 6),
                'modes' => [AddressMode::RegisterIndirect], 
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Immediate],
                'requiredOperands' => 1,
                'handler' => 'handleJmp'
            ],
            'load' => [
                'code' => self::LOAD,
                'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
                'dreg' => [OperandType::Register],
                'sreg' => [
                    OperandType::Register, OperandType::Immediate,
                    OperandType::MemoryDirect, OperandType::RegisterIndirect,
                    OperandType::Label, OperandType::LabelIndirect
                ],
                'requiredOperands' => 2,
                'handler' => 'handleLoad'
            ],
            'loadi' => [
                'code' => self::LOADI,
                'modes' => [AddressMode::RegisterIndirect],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::RegisterIndirect],
                'requiredOperands' => 2,
                'handler' => 'handleLoadIndexed'
            ],
            'loadb' => [
                'code' => self::LOADB,
                'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
                'dreg' => [OperandType::Register],
                'sreg' => [
                    OperandType::Register, OperandType::Immediate,
                    OperandType::MemoryDirect, OperandType::RegisterIndirect,
                    OperandType::Label, OperandType::LabelIndirect
                ],
                'requiredOperands' => 2,
                'handler' => 'handleLoadB'
            ],
            'store' => [
                'code' => self::STORE,
                'modes' => [AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
                'dreg' => [OperandType::MemoryDirect, OperandType::RegisterIndirect],
                'sreg' => [OperandType::Register],
                'requiredOperands' => 2,
                'handler' => 'handleStore'
            ],
            'storei' => [
                'code' => self::STOREI,
                'modes' => [AddressMode::RegisterIndirect],
                'dreg' => [OperandType::RegisterIndirect],
                'sreg' => [OperandType::Register],
                'requiredOperands' => 2,
                'handler' => 'handleStoreIndexed'
            ],
            'storeb' => [
                'code' => self::STOREB,
                'modes' => [AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
                'dreg' => [OperandType::MemoryDirect, OperandType::RegisterIndirect],
                'sreg' => [OperandType::Register],
                'requiredOperands' => 2,
                'handler' => 'handleStoreB'
            ],
            'swap' => [
                'code' => self::SWAP,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register],
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'add' => [
                'code' => self::ADD,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'scode' => 13,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'sub' => [
                'code' => self::SUB,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'scode' => 13,
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'inc' => [
                'code' => self::INC,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable, OperandType::Immediate],
                'embed' => true,
                'requiredOperands' => [1, 2],
                'handler' => 'handleGeneric'
            ],
            'dec' => [
                'code' => self::DEC,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'embed' => true,
                'requiredOperands' => [1, 2],
                'handler' => 'handleGeneric'
            ],
            'and' => [
                'code' => self::AND,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'or' => [
                'code' => self::OR,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'xor' => [
                'code' => self::XOR,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'not' => [
                'code' => self::NOT,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rol' => [
                'code' => self::ROL,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'ror' => [
                'code' => self::ROR,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shl' => [
                'code' => self::SHL,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'shr' => [
                'code' => self::SHR,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'cmp' => [
                'code' => self::CMP,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::Register],
                'sreg' => [OperandType::Register],
                'requiredOperands' => 2,
                'handler' => 'handleGeneric'
            ],
            'clc' => [
                'code' => self::CLC,
                'modes' => [AddressMode::NotApplicable],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'stc' => [
                'code' => self::STC,
                'modes' => [AddressMode::NotApplicable],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'push' => [
                'code' => self::PUSH,
                'modes' => [AddressMode::Immediate, AddressMode::Register],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Register, OperandType::Immediate],
                'scode' => 14,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'pop' => [
                'code' => self::POP,
                'modes' => [AddressMode::Register],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::Register],
                'scode' => 14,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'jsr' => [
                'code' => self::JSR,
                'modes' => [AddressMode::Immediate],
                'dreg' => [OperandType::NotApplicable],
                'dcode' => 14,
                'sreg' => [OperandType::Immediate],
                'scode' => 15,
                'requiredOperands' => 1,
                'handler' => 'handleGeneric'
            ],
            'rsr' => [
                'code' => self::RSR,
                'modes' => [AddressMode::NotApplicable],
                'dreg' => [OperandType::NotApplicable],
                'dcode' => 15,
                'sreg' => [OperandType::NotApplicable],
                'scode' => 14,
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'nop' => [
                'code' => self::NOP,
                'modes' => [AddressMode::NotApplicable],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
                'requiredOperands' => 0,
                'handler' => 'handleGeneric'
            ],
            'halt' => [
                'code' => self::HALT,
                'modes' => [AddressMode::NotApplicable],
                'dreg' => [OperandType::NotApplicable],
                'sreg' => [OperandType::NotApplicable],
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
            $opcode->embed = $mapping[$mnemonic]['embed'] ?? false;
            $opcode->requiredOperands = $mapping[$mnemonic]['requiredOperands'] ?? 0;
            $opcode->handler = $mapping[$mnemonic]['handler'] ?? null;

            return $opcode;
        }

        return null; // Return null if the mnemonic is not recognized
    }

    //*-------------------*
    //
    // OPCODE DEFINITIONS
    //
    //*-------------------*

    // JMP Instructions
    public const FETCH = 0x00;
    public const JMP = 0x00;
    public const JEQ = 0x01;
    public const JLT = 0x02;
    public const JGT = 0x03;
    public const JNEG = 0x04;
    public const JOVF = 0x05;
    public const JC = 0x06;
    public const JZ = 0x07;

    // LOAD/STORE Instructions
    public const LOAD = 0x08;
    public const LOADI = 0x09;
    public const STORE = 0x0a;
    public const STOREI = 0x0b;
    // Byte Operations
    public const LOADB = 0x20;
    public const STOREB = 0x21;
    // Swap Registers
    public const SWAP = 0x0c;

    // Arithmetic Instructions
    public const ADD = 0x0d;
    public const SUB = 0x0e;
    public const INC = 0x11;
    public const DEC = 0x12;
    // With CARRY/BORROW
    public const ADC = 0x22;
    public const SUBB = 0x23;

    // Logical Operations
    public const AND = 0x13;
    public const OR = 0x14;
    public const XOR = 0x15;
    public const NOT = 0x16;
    public const ROL = 0x17;
    public const ROR = 0x18;
    public const SHL = 0x19;
    public const SHR = 0x1a;
    public const CMP = 0x1b;

    // Flag Controls
    public const CLC = 0x1c;
    public const STC = 0x1d;

    // Stack Operations
    public const PUSH = 0x30;
    public const POP = 0x31;
    public const JSR = 0x32;
    public const RSR = 0x33;

    public const NOP = 0x3e;
    public const HALT = 0x3f;
}