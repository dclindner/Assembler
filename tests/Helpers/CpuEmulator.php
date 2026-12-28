<?php

declare(strict_types=1);

namespace Tests\Helpers;

use App\Assembler\Types\OpCode;
use RuntimeException;

/**
 * CpuEmulator
 *
 * A Lightweight software emulator for the custom 16-bit CPU created in
 * Digital. It matches values from InstructionEncoder / RegisterType / OpCode
 * encodings and supports DMON/DBASIC memory-mapped I/O (rdkbd=0x7000,
 * rdkbdst=0x7001, wrtty=0x7002).
 *
 * @copyright 2026 All Rights Reserved.
 */
final class CpuEmulator
{
    public const int REG_AX = 0;

    public const int REG_BX = 1;

    public const int REG_CX = 2;

    public const int REG_DX = 3;

    public const int REG_AH = 4;

    public const int REG_AL = 5;

    public const int REG_BH = 6;

    public const int REG_BL = 7;

    public const int REG_EX = 8;

    public const int REG_FX = 9;

    public const int REG_SBP = 11;

    public const int REG_IX = 12;

    public const int REG_TD = 13;

    public const int REG_SP = 14;

    public const int REG_PC = 15;

    private const int IO_RDKBD = 0x7000;

    private const int IO_RDKBDST = 0x7001;

    private const int IO_WRTTY = 0x7002;

    private const int IRQ0_VECTOR = 0xFFF0;

    /** @var array<int, int> */
    private array $mem;

    /** @var array<int, int> */
    private array $regs;

    private int $ctrl = 0;

    private bool $flagZ = false;

    private bool $flagN = false;

    private bool $flagC = false;

    private bool $flagO = false;

    private bool $flagEq = false;

    private bool $flagGt = false;

    private bool $flagLt = false;

    /** @var list<int> */
    private array $inputQueue = [];

    private string $output = '';

    private int $idleSteps = 0;

    /**
     * Constructor
     *
     * kbdCountAddress must be set to the corresponding count label of the
     * assembled program.  It is used to determine if there is input available
     * within a kbdBuffer.  If input is not required, set to null.
     */
    public function __construct(
        private readonly ?int $kbdCountAddress = null,
    ) {
        $this->mem = array_fill(0, 0x10000, 0);
        $this->regs = array_fill(0, 16, 0);
    }

    /**
     * loadBinaryFile
     *
     * This function loads a .bin file located at $path, and places it in
     * memory beginning at the $baseAddress.
     */
    public function loadBinaryFile(string $path, int $baseAddress = 0): void
    {
        $rom = file_get_contents($path);

        if ($rom === false) {
            throw new RuntimeException("Cannot read binary file: {$path}");
        }

        $length = mb_strlen($rom, '8bit');

        for ($i = 0; $i < $length; $i++) {
            $this->mem[($baseAddress + $i) & 0xFFFF] = ord($rom[$i]);
        }
    }

    /**
     * boot
     *
     * This function kicks off execution, yielding on input.
     */
    public function boot(int $maxSteps = 500000): string
    {
        $this->output = '';
        $this->runUntilIdle($maxSteps);

        return $this->output;
    }

    /**
     * sendLine
     *
     * This function queues input for processing.  Similar to boot(), this
     * function yields once the input has been processes and awaits for 
     * additional input.
     */
    public function sendLine(string $line, int $maxSteps = 500000): string
    {
        $this->output = '';
        $length = mb_strlen($line, '8bit');

        for ($i = 0; $i < $length; $i++) {
            $this->inputQueue[] = ord($line[$i]);
        }

        $this->inputQueue[] = 0x0D;
        $this->runUntilIdle($maxSteps);

        return $this->output;
    }

    /**
     * runUntilIdle
     *
     * This function continues execution at the current PC, and
     * yields when $maxSteps is reached, $idleSteps exceeds 400 or 
     * a HALT instruction occurs.
     */
    public function runUntilIdle(int $maxSteps = 500000): void
    {
        $this->idleSteps = 0;

        for ($step = 0; $step < $maxSteps; $step++) {
            if ($this->shouldTriggerIrq0()) {
                $this->enterIrq0();
            }

            $outputBefore = $this->output;
            $queueBefore = count($this->inputQueue);

            if ($this->step()) {
                // echo "HALT Executed.\n";

                return;
            }

            if ($this->output !== $outputBefore || count($this->inputQueue) !== $queueBefore) {
                $this->idleSteps = 0;

                continue;
            }

            if ($this->isWaitingForInput()) {
                $this->idleSteps++;

                if ($this->idleSteps >= 400) {

                    return;
                }
            }
        }

        throw new RuntimeException(sprintf(
            'CPU emulator step limit reached (%d) at PC=0x%04X SP=0x%04X.',
            $maxSteps,
            $this->regs[self::REG_PC],
            $this->regs[self::REG_SP]
        ));
    }

    /**
     * readByte
     *
     * Read a single byte from memory at the address given
     */
    public function readByte(int $addr): int
    {
        $a = $addr & 0xFFFF;

        if ($a === self::IO_RDKBDST) {
            return $this->inputQueue !== [] ? 1 : 0;
        }

        if ($a === self::IO_RDKBD) {
            return $this->inputQueue !== [] ? array_shift($this->inputQueue) : 0;
        }

        return $this->mem[$a];
    }

    /**
     * readWord
     *
     * Read a full word from memory at the address given.
     */
    public function readWord(int $addr): int
    {
        $a = $addr & 0xFFFF;

        if ($a === self::IO_RDKBDST) {
            return $this->inputQueue !== [] ? 1 : 0;
        }

        if ($a === self::IO_RDKBD) {
            return $this->inputQueue !== [] ? array_shift($this->inputQueue) : 0;
        }

        return $this->mem[$a] | ($this->mem[($a + 1) & 0xFFFF] << 8);
    }

    /**
     * readRegister
     *
     * Return the value of a given register.
     */
    public function readRegister(int $id): int
    {
        return match ($id) {
            self::REG_AH => ($this->regs[self::REG_AX] >> 8) & 0xFF,
            self::REG_AL => $this->regs[self::REG_AX] & 0xFF,
            self::REG_BH => ($this->regs[self::REG_BX] >> 8) & 0xFF,
            self::REG_BL => $this->regs[self::REG_BX] & 0xFF,
            default => $this->regs[$id] & 0xFFFF,
        };
    }

    /**
     * shouldTriggerIrg0
     *
     * This returns true if interrupts (GIE) are enabled and 
     * where keyboard input has been received.  
     */
    private function shouldTriggerIrq0(): bool
    {
        if (($this->ctrl & 1) === 0 || $this->inputQueue === []) {
            return false;
        }

        if ($this->kbdCountAddress === null) {
            return true;
        }

        return $this->readWord($this->kbdCountAddress) === 0;
    }

    private function enterIrq0(): void
    {
        // Hardware clears GIE on interrupt entry.
        $this->ctrl &= ~1;
        $sp = $this->regs[self::REG_SP];
        $this->writeWord($sp, $this->regs[self::REG_PC]);
        $sp = ($sp - 2) & 0xFFFF;
        $this->writeWord($sp, $this->getFlags());
        $this->regs[self::REG_SP] = ($sp - 2) & 0xFFFF;
        $this->regs[self::REG_PC] = $this->readWord(self::IRQ0_VECTOR);
        $this->idleSteps = 0;
    }

    private function isWaitingForInput(): bool
    {
        if ($this->inputQueue !== []) {
            return false;
        }

        if ($this->kbdCountAddress !== null && $this->readWord($this->kbdCountAddress) !== 0) {
            return false;
        }

        return str_ends_with($this->output, '> ') || str_ends_with($this->output, '? ');
    }

    /**
     * Step
     *
     * Execute a single instruction.
     * Returns true when HALT is executed.
     */
    private function step(): bool
    {
        $pc = $this->regs[self::REG_PC];
        $ir = $this->fetchImmediateWord();

        $addressMode = ($ir >> 14) & 0x3;
        $opcode = ($ir >> 8) & 0x3F;
        $smode = ($ir >> 4) & 0xF;
        $dmode = $ir & 0xF;

        switch ($opcode) {
            case OpCode::JMP:
                $this->regs[self::REG_PC] = $this->readWord($this->regs[self::REG_PC]);
                break;

            case OpCode::JEQ: // JEQ, JNE
            case OpCode::JZ: // JZ, JNZ
                $this->jumpIf($dmode === 0 ? $this->flagZ : ! $this->flagZ);
                break;

            case OpCode::JLT: // JLT, JGE
            case OpCode::JC: // JC, JNC, JB, JNB
                $this->jumpIf($dmode === 0 ? $this->flagC : ! $this->flagC);
                break;

            case OpCode::JGT: // JGT, JLE
                $this->jumpIf($dmode === 0 ? (! $this->flagC && ! $this->flagZ) : ($this->flagC || $this->flagZ));
                break;

            case OpCode::JNEG: // JNEG, JPOS
                $this->jumpIf($dmode === 0 ? $this->flagN : ! $this->flagN);
                break;

            case OpCode::JOVF: // JOVF, JNO
                $this->jumpIf($dmode === 0 ? $this->flagO : ! $this->flagO);
                break;

            case OpCode::LOAD:
                $val = match ($addressMode) {
                    // AddressMode::Register
                    0 => $this->readRegister($smode),
                    // AddressMode::Immediate
                    1 => $this->fetchImmediateWord(),
                    // AddressMode::RegisterIndirect
                    2 => $this->isByteRegister($dmode)
                        ? $this->readByte($this->readRegister($smode))
                        : $this->readWord($this->readRegister($smode)),
                    // AddressMode::MemoryDirect
                    default => $this->isByteRegister($dmode)
                        ? $this->readByte($this->fetchImmediateWord())
                        : $this->readWord($this->fetchImmediateWord()),
                };

                $this->writeRegister($dmode, $val);
                break;

            case OpCode::LOADI:
                $addr = ($this->readRegister($smode) + $this->regs[self::REG_IX]) & 0xFFFF;
                $val = $this->isByteRegister($dmode) ? $this->readByte($addr) : $this->readWord($addr);
                $this->writeRegister($dmode, $val);
                break;

            case OpCode::STORE:
                $val = $this->readRegister($smode);
                $addr = $addressMode === 2 ? $this->readRegister($dmode) : $this->fetchImmediateWord();

                if ($this->isByteRegister($smode)) {
                    $this->writeByte($addr, $val);
                } else {
                    $this->writeWord($addr, $val);
                }

                break;

            case OpCode::STOREI:
                $addr = ($this->readRegister($dmode) + $this->regs[self::REG_IX]) & 0xFFFF;
                $val = $this->readRegister($smode);

                if ($this->isByteRegister($smode)) {
                    $this->writeByte($addr, $val);
                } else {
                    $this->writeWord($addr, $val);
                }

                break;

            case OpCode::SWAP:
                $a = $this->readRegister($dmode);
                $b = $this->readRegister($smode);
                $this->writeRegister($dmode, $b);
                $this->writeRegister($smode, $a);
                break;

            case OpCode::ADD:
                $a = $this->readRegister($dmode);
                $b = $this->readSourceOperand($addressMode, $smode);
                $sum = $a + $b;
                $this->flagC = $sum > 0xFFFF;
                $this->flagO = ((~($a ^ $b) & ($a ^ $sum)) & 0x8000) !== 0;
                $this->writeRegister($dmode, $sum);
                $this->updateFlags($sum);
                break;

            case OpCode::ADC:
                $a = $this->readRegister($dmode);
                $b = $this->readSourceOperand($addressMode, $smode);
                $sum = $a + $b + ($this->flagC ? 1 : 0);
                $this->flagC = $sum > 0xFFFF;
                $this->flagO = ((~($a ^ $b) & ($a ^ $sum)) & 0x8000) !== 0;
                $this->writeRegister($dmode, $sum);
                $this->updateFlags($sum);
                break;

            case OpCode::SBB:
                $a = $this->readRegister($dmode);
                $b = $this->readSourceOperand($addressMode, $smode);
                $borrow = $this->flagC ? 1 : 0;
                $diff = $a - $b - $borrow;
                $this->flagC = $a < ($b + $borrow);
                $this->flagO = ((($a ^ $b) & ($a ^ $diff)) & 0x8000) !== 0;
                $this->writeRegister($dmode, $diff);
                $this->updateFlags($diff);
                break;

            case OpCode::SUB:
                $a = $this->readRegister($dmode);
                $b = $this->readSourceOperand($addressMode, $smode);
                $diff = $a - $b;
                $this->flagC = $a < $b;
                $this->flagO = ((($a ^ $b) & ($a ^ $diff)) & 0x8000) !== 0;
                $this->writeRegister($dmode, $diff);
                $this->updateFlags($diff);
                break;

            case OpCode::MUL:
                $prod = $this->readRegister($dmode) * $this->readRegister($smode);
                $this->regs[self::REG_TD] = ($prod >> 16) & 0xFFFF;
                $this->writeRegister($dmode, $prod & 0xFFFF);
                $this->updateFlags($prod);
                break;

            case OpCode::DIV:
                $a = $this->readRegister($dmode);
                $b = $this->readRegister($smode);

                if ($b === 0) {
                    $this->regs[self::REG_TD] = 0;
                    $this->writeRegister($dmode, 0xFFFF);
                } else {
                    // TD holds the remainder.
                    $this->regs[self::REG_TD] = $a % $b;
                    $this->writeRegister($dmode, intdiv($a, $b));
                }

                $this->updateFlags($this->readRegister($dmode));
                break;

            case OpCode::INC:
                $result = $this->readRegister($dmode) + $smode;
                $this->flagC = $result > 0xFFFF;
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::DEC:
                $a = $this->readRegister($dmode);
                $result = $a - $smode;
                $this->flagC = $a === 0;
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::AND:
                $result = $this->readRegister($dmode) & ($addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($smode));
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::OR:
                $result = $this->readRegister($dmode) | ($addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($smode));
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::XOR:
                $result = $this->readRegister($dmode) ^ ($addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($smode));
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::NOT:
                $result = (~$this->readRegister($dmode)) & 0xFFFF;
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::ROL:
                $result = $this->rotateLeft($this->readRegister($dmode), $smode, 16);
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::ROR:
                $result = $this->rotateRight($this->readRegister($dmode), $smode, 16);
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::SHL:
                $result = ($this->readRegister($dmode) << $smode) & 0xFFFF;
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::SHR:
                $result = ($this->readRegister($dmode) >> $smode) & 0xFFFF;
                $this->writeRegister($dmode, $result);
                $this->updateFlags($result);
                break;

            case OpCode::CMP:
                $a = $this->readRegister($dmode);
                $b = $addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($smode);
                $diff = $a - $b;
                $this->flagC = $a < $b;
                $this->flagLt = $a < $b;
                $this->flagGt = (! $this->flagLt) && $diff !== 0;
                $this->flagO = ((($a ^ $b) & ($a ^ $diff)) & 0x8000) !== 0;
                $this->updateFlags($diff);
                break;

            case OpCode::CLC:
                $this->flagC = false;
                break;

            case OpCode::STC:
                $this->flagC = true;
                break;

            case OpCode::LDF: // Load Flags to Register
                if (! $this->isByteRegister($dmode)) {
                    throw new RuntimeException(sprintf(
                        'Invalid Byte Register 0x%02X for LDF (IR=0x%04X) at PC=0x%04X.',
                        $dmode,
                        $ir,
                        $pc
                    ));
                }

                $this->writeRegister($dmode, $this->getFlags());
                break;

            case OpCode::STF: // Set Flags
                if (! $this->isByteRegister($dmode)) {
                    throw new RuntimeException(sprintf(
                        'Invalid Byte Register 0x%02X for STF (IR=0x%04X) at PC=0x%04X.',
                        $dmode,
                        $ir,
                        $pc
                    ));
                }

                $this->setFlags($this->readRegister($dmode));
                break;

            case OpCode::PUSH:
                $val = $addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($dmode);
                $this->writeWord($this->regs[self::REG_SP], $val);
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] - 2) & 0xFFFF;
                break;

            case OpCode::POP:
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $this->writeRegister($dmode, $this->readWord($this->regs[self::REG_SP]));
                break;

            case OpCode::JSR:
                $target = $this->fetchImmediateWord();
                $this->writeWord($this->regs[self::REG_SP], $this->regs[self::REG_PC]);
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] - 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $target;
                break;

            case OpCode::RSR:
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $this->readWord($this->regs[self::REG_SP]);
                break;

            case OpCode::LCR:
                $this->writeRegister($dmode, $this->ctrl);
                break;

            case OpCode::SCR:
                $this->ctrl = $addressMode === 1 ? $this->fetchImmediateWord() : $this->readRegister($dmode);
                break;

            case OpCode::RTI:
                $sp = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $this->setFlags($this->readWord($sp));
                $sp = ($sp + 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $this->readWord($sp);
                $this->regs[self::REG_SP] = $sp;
                break;

            case OpCode::NOP:
                break;

            case OpCode::HALT:
                $this->regs[self::REG_PC] = $pc;

                return true;

            default:
                throw new RuntimeException(sprintf(
                    'Unhandled opcode 0x%02X (IR=0x%04X) at PC=0x%04X.',
                    $opcode,
                    $ir,
                    $pc
                ));
        }

        return false;
    }

    private function fetchImmediateWord(): int
    {
        $word = $this->readWord($this->regs[self::REG_PC]);
        $this->regs[self::REG_PC] = ($this->regs[self::REG_PC] + 2) & 0xFFFF;

        return $word;
    }

    private function jumpIf(bool $condition): void
    {
        $target = $this->fetchImmediateWord();

        if ($condition) {
            $this->regs[self::REG_PC] = $target;
        }
    }

    private function readSourceOperand(int $addressMode, int $smode): int
    {
        return match ($addressMode) {
            // AddressMode::Register
            0 => $this->readRegister($smode),
            // AddressMode::Immediate
            1 => $this->fetchImmediateWord(),
            // AddressMode::RegisterIndirect
            2 => $this->readWord($this->readRegister($smode)),
            // AddressMode::MemoryDirect
            default => $this->readWord($this->fetchImmediateWord()),
        };
    }

    private function writeRegister(int $id, int $val): void
    {
        switch ($id) {
            case self::REG_AH:
                $this->regs[self::REG_AX] = ($this->regs[self::REG_AX] & 0x00FF) | (($val & 0xFF) << 8);
                break;
            case self::REG_AL:
                $this->regs[self::REG_AX] = ($this->regs[self::REG_AX] & 0xFF00) | ($val & 0xFF);
                break;
            case self::REG_BH:
                $this->regs[self::REG_BX] = ($this->regs[self::REG_BX] & 0x00FF) | (($val & 0xFF) << 8);
                break;
            case self::REG_BL:
                $this->regs[self::REG_BX] = ($this->regs[self::REG_BX] & 0xFF00) | ($val & 0xFF);
                break;
            default:
                $this->regs[$id] = $val & 0xFFFF;
        }
    }

    private function isByteRegister(int $id): bool
    {
        return $id >= self::REG_AH && $id <= self::REG_BL;
    }

    private function writeByte(int $addr, int $val): void
    {
        $a = $addr & 0xFFFF;

        if ($a === self::IO_WRTTY) {
            $ch = $val & 0xFF;
            $this->output .= $ch === 0x0C ? '[CLS]' : chr($ch);

            return;
        }

        $this->mem[$a] = $val & 0xFF;
    }

    private function writeWord(int $addr, int $val): void
    {
        $a = $addr & 0xFFFF;

        if ($a === self::IO_WRTTY) {
            $ch = $val & 0xFF;
            $this->output .= $ch === 0x0C ? '[CLS]' : chr($ch);

            return;
        }

        $this->mem[$a] = $val & 0xFF;
        $this->mem[($a + 1) & 0xFFFF] = ($val >> 8) & 0xFF;
    }

    private function updateFlags(int $result): void
    {
        $r = $result & 0xFFFF;
        $this->flagZ = $r === 0;
        $this->flagEq = $this->flagZ;
        $this->flagN = ($r & 0x8000) !== 0;
    }

    private function setFlags(int $value): void
    {
        $this->flagZ = ($value & 0x01) !== 0;
        $this->flagO = ($value & 0x02) !== 0;
        $this->flagEq = ($value & 0x04) !== 0;
        $this->flagGt = ($value & 0x08) !== 0;
        $this->flagLt = ($value & 0x10) !== 0;
        $this->flagC = ($value & 0x20) !== 0;
        $this->flagN = ($value & 0x40) !== 0;
    }

    private function getFlags(): int
    {
        $flags = 0;

        $flags |= $this->flagZ ? 0x01 : 0;
        $flags |= $this->flagO ? 0x02 : 0;
        $flags |= $this->flagEq ? 0x04 : 0;
        $flags |= $this->flagGt ? 0x08 : 0;
        $flags |= $this->flagLt ? 0x10 : 0;
        $flags |= $this->flagC ? 0x20 : 0;
        $flags |= $this->flagN ? 0x40 : 0;

        return $flags;
    }

    private function rotateLeft(int $value, int $shift, int $bits = 32): int
    {
        $shift %= $bits;
        $mask = (1 << $bits) - 1;
        $value &= $mask;

        return (($value << $shift) | ($value >> ($bits - $shift))) & $mask;
    }

    private function rotateRight(int $value, int $shift, int $bits = 32): int
    {
        $shift %= $bits;
        $mask = (1 << $bits) - 1;
        $value &= $mask;

        return (($value >> $shift) | ($value << ($bits - $shift))) & $mask;
    }
}
