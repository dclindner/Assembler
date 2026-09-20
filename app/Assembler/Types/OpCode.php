<?php

declare(strict_types=1);

namespace App\Assembler\Types;

/**
 * OpCode Class
 * This class defines all assembly instructions and their respective machine code.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 *
 * @phpstan-type opCodeItem array{
 *     code: int,
 *     modes: array<AddressMode>,
 *     dmode: array<AddressMode>,
 *     dcode?: int,
 *     smode: array<AddressMode>,
 *     scode?: int,
 *     embed?: bool,
 *     requiredOperands: int|array<int>,
 * }
 * 
 * @phpstan-type opCodeDef array<string, opCodeItem>
 */
final class OpCode
{
    public string $mnemonic;

    /** @var array<AddressMode> $modes */
    public array $modes;

    public int $code;

    /** @var array<AddressMode> $dmode */
    public array $dmode;

    public ?int $dcode;

    /** @var array<AddressMode> $smode */
    public array $smode;

    public ?int $scode;

    public bool $embed;

    /** @var integer|int[] */
    public int|array $requiredOperands;

    const OPCODE_SIZE_ONE = 2;
    const OPCODE_SIZE_TWO = 4;

    /**
     * @var opCodeDef $mapping
     */
    public static $mapping = [
        'jmp' => [
            'code' => self::JMP,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jeq' => [
            'code' => self::JEQ,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jne' => [
            'code' => self::JNE,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jlt' => [
            'code' => self::JLT,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jge' => [
            'code' => self::JGE,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jgt' => [
            'code' => self::JGT,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jle' => [
            'code' => self::JLE,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jneg' => [
            'code' => self::JNEG,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jpos' => [
            'code' => self::JPOS,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jovf' => [
            'code' => self::JOVF,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jno' => [
            'code' => self::JNO,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jc' => [
            'code' => self::JC,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jnc' => [
            'code' => self::JNC,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jb' => [
            'code' => self::JB,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jnb' => [
            'code' => self::JNB,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jz' => [
            'code' => self::JZ,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'jnz' => [
            'code' => self::JNZ,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 1,
            'smode' => [AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'load' => [
            'code' => self::LOAD,
            'modes' => [
                AddressMode::Immediate, AddressMode::Register,
                AddressMode::MemoryDirect, AddressMode::RegisterIndirect
            ],
            'dmode' => [AddressMode::Register],
            'smode' => [
                AddressMode::Register, AddressMode::Immediate,
                AddressMode::MemoryDirect, AddressMode::RegisterIndirect,
            ],
            'requiredOperands' => 2,
        ],
        'loadi' => [
            'code' => self::LOADI,
            'modes' => [AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::RegisterIndirect],
            'requiredOperands' => 3,
        ],
        'store' => [
            'code' => self::STORE,
            'modes' => [AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'smode' => [AddressMode::Register],
            'requiredOperands' => 2,
        ],
        'storei' => [
            'code' => self::STOREI,
            'modes' => [AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::RegisterIndirect],
            'smode' => [AddressMode::Register],
            'requiredOperands' => 3,
        ],
        'swap' => [
            'code' => self::SWAP,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register],
            'requiredOperands' => 2,
        ],
        'add' => [
            'code' => self::ADD,
            'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'mul' => [
            'code' => self::MUL,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'div' => [
            'code' => self::DIV,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'adc' => [
            'code' => self::ADC,
            'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'sub' => [
            'code' => self::SUB,
            'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'sbb' => [
            'code' => self::SBB,
            'modes' => [AddressMode::Immediate, AddressMode::Register, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate, AddressMode::MemoryDirect, AddressMode::RegisterIndirect],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'inc' => [
            'code' => self::INC,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'dec' => [
            'code' => self::DEC,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'and' => [
            'code' => self::AND,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'or' => [
            'code' => self::OR,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'xor' => [
            'code' => self::XOR,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'not' => [
            'code' => self::NOT,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 1,
        ],
        'rol' => [
            'code' => self::ROL,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'ror' => [
            'code' => self::ROR,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'shl' => [
            'code' => self::SHL,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'shr' => [
            'code' => self::SHR,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable, AddressMode::Immediate],
            'embed' => true,
            'requiredOperands' => [1, 2],
        ],
        'cmp' => [
            'code' => self::CMP,
            'modes' => [AddressMode::Register, AddressMode::Immediate],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 13,
            'requiredOperands' => 2,
        ],
        'clc' => [
            'code' => self::CLC,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 0,
        ],
        'stc' => [
            'code' => self::STC,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 0,
        ],
        'ldf' => [
            'code' => self::LDF,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 1,
        ],
        'stf' => [
            'code' => self::STF,
            'modes' => [AddressMode::Register, AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 13,
            'requiredOperands' => 1,
        ],
        'lcr' => [
            'code' => self::LCR,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::Register],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 1,
        ],
        'scr' => [
            'code' => self::SCR,
            'modes' => [AddressMode::Register, AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'requiredOperands' => 1,
        ],
        'push' => [
            'code' => self::PUSH,
            'modes' => [AddressMode::Immediate, AddressMode::Register],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Register, AddressMode::Immediate],
            'scode' => 14,
            'requiredOperands' => 1,
        ],
        'pop' => [
            'code' => self::POP,
            'modes' => [AddressMode::Register],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::Register],
            'scode' => 14,
            'requiredOperands' => 1,
        ],
        'int' => [
            'code' => self::INT,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 14,
            'smode' => [AddressMode::NotApplicable],
            'scode' => 15,
            'requiredOperands' => 1,
        ],
        'rti' => [
            'code' => self::RTI,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 14,
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 0,
        ],
        'jsr' => [
            'code' => self::JSR,
            'modes' => [AddressMode::Immediate],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 14,
            'smode' => [AddressMode::Immediate],
            'scode' => 15,
            'requiredOperands' => 1,
        ],
        'rsr' => [
            'code' => self::RSR,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'dcode' => 15,
            'smode' => [AddressMode::NotApplicable],
            'scode' => 14,
            'requiredOperands' => 0,
        ],
        'nop' => [
            'code' => self::NOP,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 0,
        ],
        'halt' => [
            'code' => self::HALT,
            'modes' => [AddressMode::NotApplicable],
            'dmode' => [AddressMode::NotApplicable],
            'smode' => [AddressMode::NotApplicable],
            'requiredOperands' => 0,
        ],
    ];

    public function __construct(string $mnemonic)
    {
        // The mnemonic is the human-readable name of the instruction, e.g., "load", "add", etc.
        $this->mnemonic = $mnemonic;
        $this->modes = [];

        // Initialize register modes
        $this->dmode = [AddressMode::NotApplicable];
        $this->dcode = null;
        $this->smode = [AddressMode::NotApplicable];
        $this->scode = null;
        $this->embed = false;

        $this->requiredOperands = 0;

        // The code is the numeric representation of the instruction, which will be used in the machine code output.
        $this->code = 0;
    }

    public function __toString()
    {
        $srcModes = implode(', ', array_map(fn($mode) => $mode->name, $this->smode));
        $destModes = implode(', ', array_map(fn($mode) => $mode->name, $this->dmode));
        $requiredOperands = \is_array($this->requiredOperands) ? "[" . \implode(", ", $this->requiredOperands) . "]" : $this->requiredOperands;

        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dmode: [{$destModes}], smode: [{$srcModes}], requiredOperands: {$requiredOperands})";
    }

    /**
     * Returns an Opcode given a Mnemonic
     *
     * @param string $mnemonic
     * @return self|null
     */
    public static function fromMnemonic(string $mnemonic): ?self
    {
        if (isset(self::$mapping[$mnemonic])) {
            $opcode = new self($mnemonic);
            $opcode->code = self::$mapping[$mnemonic]['code'];
            $opcode->modes = self::$mapping[$mnemonic]['modes'];
            $opcode->dmode = self::$mapping[$mnemonic]['dmode'];
            $opcode->dcode = self::$mapping[$mnemonic]['dcode'] ?? null;
            $opcode->smode = self::$mapping[$mnemonic]['smode'];
            $opcode->scode = self::$mapping[$mnemonic]['scode'] ?? null;
            $opcode->embed = self::$mapping[$mnemonic]['embed'] ?? false;
            $opcode->requiredOperands = self::$mapping[$mnemonic]['requiredOperands'];

            return $opcode;
        }

        return null;            // Return null if the mnemonic is not recognized
    }

    //*-------------------*
    //
    // OPCODE DEFINITIONS
    // 44 Opcodes Used
    // 20 Unused
    //
    //*-------------------*

    // FETCH - Operations executed
    // during every new instruction.
    public const FETCH = 0x00;

    // JMP Instructions
    public const JMP   = 0x00;
    public const JEQ   = 0x01;
    public const GJMP  = 0x01;
    public const GNOJMP= 0x02;
    public const JNE   = 0x01;
    public const JLT   = 0x02;
    public const JGE   = 0x02;
    public const JGT   = 0x03;
    public const JLE   = 0x03;
    public const JNEG  = 0x04;
    public const JPOS  = 0x04;
    public const JOVF  = 0x05;
    public const JNO   = 0x05;
    public const JC    = 0x06;
    public const JNC   = 0x06;
    public const JB    = 0x06;
    public const JNB   = 0x06;
    public const JZ    = 0x07;
    public const JNZ   = 0x07;

    // LOAD/STORE Instructions
    public const LOAD   = 0x08;
    public const LOADI  = 0x09;
    public const STORE  = 0x0a;
    public const STOREI = 0x0b;

    // Swap Registers
    public const SWAP   = 0x0c;

    // Arithmetic Instructions
    public const ADD = 0x0d;
    public const SUB = 0x0e;
    public const MUL = 0x0f;
    public const DIV = 0x10;
    public const INC = 0x11;
    public const DEC = 0x12;
    // With CARRY/BORROW
    public const ADC = 0x23;
    public const SBB = 0x24;

    // Logical Operations
    public const AND = 0x13;
    public const OR  = 0x14;
    public const XOR = 0x15;
    public const NOT = 0x16;
    public const ROL = 0x17;
    public const ROR = 0x18;
    public const SHL = 0x19;
    public const SHR = 0x1a;
    public const CMP = 0x1b;

    // Flag & System Controls
    public const CLC = 0x1c;    // Clear Carry
    public const STC = 0x1d;    // Set Carry
    public const LDF = 0x1e;    // Load Status Flags
    public const STF = 0x1f;    // Store Status Flags
    public const LCR = 0x34;    // Load Control Register
    public const SCR = 0x35;    // Store Control Register

    // Stack & Call Operations
    public const PUSH = 0x30;
    public const POP  = 0x31;
    public const JSR  = 0x32;
    public const RSR  = 0x33;
    public const INT  = 0x36;
    public const RTI  = 0x37;

    public const NOP  = 0x3e;
    public const HALT = 0x3f;
}
