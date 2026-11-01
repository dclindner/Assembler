<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use function is_array;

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
 * @phpstan-type opCodeDef array<string, opCodeItem>
 */
final class OpCode
{
    public const int OPCODE_SIZE_ONE = 2;

    public const int OPCODE_SIZE_TWO = 4;

    // *-------------------*
    //
    // OPCODE DEFINITIONS
    // 44 Opcodes Used
    // 20 Unused
    //
    // *-------------------*

    // FETCH - Operations executed
    // during every new instruction.
    public const int FETCH = 0x00;

    // JMP Instructions
    public const int JMP = 0x00;

    public const int JEQ = 0x01;

    public const int GJMP = 0x01;

    public const int GNOJMP = 0x02;

    public const int JNE = 0x01;

    public const int JLT = 0x02;

    public const int JGE = 0x02;

    public const int JGT = 0x03;

    public const int JLE = 0x03;

    public const int JNEG = 0x04;

    public const int JPOS = 0x04;

    public const int JOVF = 0x05;

    public const int JNO = 0x05;

    public const int JC = 0x06;

    public const int JNC = 0x06;

    public const int JB = 0x06;

    public const int JNB = 0x06;

    public const int JZ = 0x07;

    public const int JNZ = 0x07;

    // LOAD/STORE Instructions
    public const int LOAD = 0x08;

    public const int LOADI = 0x09;

    public const int STORE = 0x0A;

    public const int STOREI = 0x0B;

    // Swap Registers
    public const int SWAP = 0x0C;

    // Arithmetic Instructions
    public const int ADD = 0x0D;

    public const int SUB = 0x0E;

    public const int MUL = 0x0F;

    public const int DIV = 0x10;

    public const int INC = 0x11;

    public const int DEC = 0x12;

    // With CARRY/BORROW
    public const int ADC = 0x23;

    public const int SBB = 0x24;

    // Logical Operations
    public const int AND = 0x13;

    public const int OR = 0x14;

    public const int XOR = 0x15;

    public const int NOT = 0x16;

    public const int ROL = 0x17;

    public const int ROR = 0x18;

    public const int SHL = 0x19;

    public const int SHR = 0x1A;

    public const int CMP = 0x1B;

    // Flag & System Controls
    public const int CLC = 0x1C;    // Clear Carry

    public const int STC = 0x1D;    // Set Carry

    public const int LDF = 0x1E;    // Load Status Flags

    public const int STF = 0x1F;    // Store Status Flags

    public const int LCR = 0x34;    // Load Control Register

    public const int SCR = 0x35;    // Store Control Register

    // Stack & Call Operations
    public const int PUSH = 0x30;

    public const int POP = 0x31;

    public const int JSR = 0x32;

    public const int RSR = 0x33;

    public const int INT = 0x36;

    public const int RTI = 0x37;

    public const int NOP = 0x3E;

    public const int HALT = 0x3F;

    public string $mnemonic;

    /** @var array<AddressMode> */
    public array $modes;

    public int $code;

    /** @var array<AddressMode> */
    public array $dmode;

    public ?int $dcode;

    /** @var array<AddressMode> */
    public array $smode;

    public ?int $scode;

    public bool $embed;

    /** @var int|int[] */
    public int|array $requiredOperands;

    /**
     * @var opCodeDef
     */
    public static array $mapping = [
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
                AddressMode::MemoryDirect, AddressMode::RegisterIndirect,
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
        $srcModes = implode(', ', array_map(fn (AddressMode $mode) => $mode->name, $this->smode));
        $destModes = implode(', ', array_map(fn (AddressMode $mode) => $mode->name, $this->dmode));
        $requiredOperands = is_array($this->requiredOperands) ? '['.\implode(', ', $this->requiredOperands).']' : $this->requiredOperands;

        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code}, dmode: [{$destModes}], smode: [{$srcModes}], requiredOperands: {$requiredOperands})";
    }

    /**
     * Returns an Opcode given a Mnemonic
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
}
