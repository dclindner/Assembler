<?php

declare(strict_types=1);

namespace Tests\Helpers;

use RuntimeException;

/**
 * Lightweight software emulator for the custom 16-bit CPU.
 * Matches InstructionEncoder / RegisterType / OpCode encodings and
 * DMON/DBASIC memory-mapped I/O (rdkbd=0x7000, rdkbdst=0x7001, wrtty=0x7002).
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

    /** @var list<int> */
    private array $inputQueue = [];

    private string $output = '';

    private int $idleSteps = 0;

    public function __construct(
        private readonly ?int $kbdCountAddress = null,
    ) {
        $this->mem = array_fill(0, 0x10000, 0);
        $this->regs = array_fill(0, 16, 0);
    }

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

    public function boot(int $maxSteps = 500000): string
    {
        $this->output = '';
        $this->runUntilIdle($maxSteps);

        return $this->output;
    }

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
        $flags = ($this->flagZ ? 0x80 : 0)
            | ($this->flagN ? 0x40 : 0)
            | ($this->flagC ? 0x20 : 0)
            | ($this->flagO ? 0x10 : 0);
        $this->writeWord($sp, $flags);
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
     * Execute a single instruction.
     * Returns true when HALT is executed.
     */
    private function step(): bool
    {
        $pc = $this->regs[self::REG_PC];
        $ir = $this->fetchWord();

        $mode = ($ir >> 14) & 0x3;
        $op = ($ir >> 8) & 0x3F;
        $smode = ($ir >> 4) & 0xF;
        $dmode = $ir & 0xF;

        switch ($op) {
            case 0x00: // JMP
                $this->regs[self::REG_PC] = $this->readWord($this->regs[self::REG_PC]);
                break;

            case 0x01: // JEQ / JNE
            case 0x07: // JZ / JNZ
                $this->jumpIf($dmode === 0 ? $this->flagZ : ! $this->flagZ);
                break;

            case 0x02: // JLT / JGE
            case 0x06: // JC / JNC / JB / JNB
                $this->jumpIf($dmode === 0 ? $this->flagC : ! $this->flagC);
                break;

            case 0x03: // JGT / JLE
                $this->jumpIf($dmode === 0 ? (! $this->flagC && ! $this->flagZ) : ($this->flagC || $this->flagZ));
                break;

            case 0x04: // JNEG / JPOS
                $this->jumpIf($dmode === 0 ? $this->flagN : ! $this->flagN);
                break;

            case 0x05: // JOVF / JNO
                $this->jumpIf($dmode === 0 ? $this->flagO : ! $this->flagO);
                break;

            case 0x08: // LOAD
                $val = match ($mode) {
                    0 => $this->readReg($smode),
                    1 => $this->fetchWord(),
                    2 => $this->isByteReg($dmode)
                        ? $this->readByte($this->readReg($smode))
                        : $this->readWord($this->readReg($smode)),
                    default => $this->isByteReg($dmode)
                        ? $this->readByte($this->fetchWord())
                        : $this->readWord($this->fetchWord()),
                };
                $this->writeReg($dmode, $val);
                break;

            case 0x09: // LOADI
                $addr = ($this->readReg($smode) + $this->regs[self::REG_IX]) & 0xFFFF;
                $val = $this->isByteReg($dmode) ? $this->readByte($addr) : $this->readWord($addr);
                $this->writeReg($dmode, $val);
                break;

            case 0x0A: // STORE
                $val = $this->readReg($smode);
                $addr = $mode === 2 ? $this->readReg($dmode) : $this->fetchWord();

                if ($this->isByteReg($smode)) {
                    $this->writeByte($addr, $val);
                } else {
                    $this->writeWord($addr, $val);
                }
                break;

            case 0x0B: // STOREI
                $addr = ($this->readReg($dmode) + $this->regs[self::REG_IX]) & 0xFFFF;
                $val = $this->readReg($smode);

                if ($this->isByteReg($smode)) {
                    $this->writeByte($addr, $val);
                } else {
                    $this->writeWord($addr, $val);
                }
                break;

            case 0x0C: // SWAP
                $a = $this->readReg($dmode);
                $b = $this->readReg($smode);
                $this->writeReg($dmode, $b);
                $this->writeReg($smode, $a);
                break;

            case 0x0D: // ADD
                $a = $this->readReg($dmode);
                $b = $this->readSourceOperand($mode, $smode);
                $sum = $a + $b;
                $this->flagC = $sum > 0xFFFF;
                $this->flagO = ((~($a ^ $b) & ($a ^ $sum)) & 0x8000) !== 0;
                $this->writeReg($dmode, $sum);
                $this->updateFlags($sum);
                break;

            case 0x0E: // SUB
                $a = $this->readReg($dmode);
                $b = $this->readSourceOperand($mode, $smode);
                $diff = $a - $b;
                $this->flagC = $a < $b;
                $this->flagO = ((($a ^ $b) & ($a ^ $diff)) & 0x8000) !== 0;
                $this->writeReg($dmode, $diff);
                $this->updateFlags($diff);
                break;

            case 0x0F: // MUL (unsigned 16x16 -> TD:dst)
                $prod = $this->readReg($dmode) * $this->readReg($smode);
                $this->regs[self::REG_TD] = ($prod >> 16) & 0xFFFF;
                $this->writeReg($dmode, $prod & 0xFFFF);
                $this->updateFlags($prod);
                break;

            case 0x10: // DIV (unsigned 16/16 -> dst=quot, TD=rem)
                $a = $this->readReg($dmode);
                $b = $this->readReg($smode);

                if ($b === 0) {
                    $this->regs[self::REG_TD] = 0;
                    $this->writeReg($dmode, 0xFFFF);
                } else {
                    $this->regs[self::REG_TD] = $a % $b;
                    $this->writeReg($dmode, intdiv($a, $b));
                }

                $this->updateFlags($this->readReg($dmode));
                break;

            case 0x11: // INC
                $res = $this->readReg($dmode) + 1;
                $this->flagC = $res > 0xFFFF;
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x12: // DEC
                $a = $this->readReg($dmode);
                $res = $a - 1;
                $this->flagC = $a === 0;
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x13: // AND
                $res = $this->readReg($dmode) & ($mode === 1 ? $this->fetchWord() : $this->readReg($smode));
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x14: // OR
                $res = $this->readReg($dmode) | ($mode === 1 ? $this->fetchWord() : $this->readReg($smode));
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x15: // XOR
                $res = $this->readReg($dmode) ^ ($mode === 1 ? $this->fetchWord() : $this->readReg($smode));
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x16: // NOT
                $res = (~$this->readReg($dmode)) & 0xFFFF;
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x19: // SHL
                $res = ($this->readReg($dmode) << $smode) & 0xFFFF;
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x1A: // SHR
                $res = ($this->readReg($dmode) >> $smode) & 0xFFFF;
                $this->writeReg($dmode, $res);
                $this->updateFlags($res);
                break;

            case 0x1B: // CMP
                $a = $this->readReg($dmode);
                $b = $mode === 1 ? $this->fetchWord() : $this->readReg($smode);
                $diff = $a - $b;
                $this->flagC = $a < $b;
                $this->flagO = ((($a ^ $b) & ($a ^ $diff)) & 0x8000) !== 0;
                $this->updateFlags($diff);
                break;

            case 0x30: // PUSH
                $val = $mode === 1 ? $this->fetchWord() : $this->readReg($dmode);
                $this->writeWord($this->regs[self::REG_SP], $val);
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] - 2) & 0xFFFF;
                break;

            case 0x31: // POP
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $this->writeReg($dmode, $this->readWord($this->regs[self::REG_SP]));
                break;

            case 0x32: // JSR
                $target = $this->fetchWord();
                $this->writeWord($this->regs[self::REG_SP], $this->regs[self::REG_PC]);
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] - 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $target;
                break;

            case 0x33: // RSR
                $this->regs[self::REG_SP] = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $this->readWord($this->regs[self::REG_SP]);
                break;

            case 0x34: // LCR
                $this->writeReg($dmode, $this->ctrl);
                break;

            case 0x35: // SCR
                $this->ctrl = $mode === 1 ? $this->fetchWord() : $this->readReg($dmode);
                break;

            case 0x37: // RTI
                $sp = ($this->regs[self::REG_SP] + 2) & 0xFFFF;
                $flags = $this->readWord($sp);
                $this->flagZ = ($flags & 0x80) !== 0;
                $this->flagN = ($flags & 0x40) !== 0;
                $this->flagC = ($flags & 0x20) !== 0;
                $this->flagO = ($flags & 0x10) !== 0;
                $sp = ($sp + 2) & 0xFFFF;
                $this->regs[self::REG_PC] = $this->readWord($sp);
                $this->regs[self::REG_SP] = $sp;
                break;

            case 0x3E: // NOP
                break;

            case 0x3F: // HALT
                $this->regs[self::REG_PC] = $pc;

                return true;

            default:
                throw new RuntimeException(sprintf(
                    'Unhandled opcode 0x%02X (IR=0x%04X) at PC=0x%04X.',
                    $op,
                    $ir,
                    $pc
                ));
        }

        return false;
    }

    private function fetchWord(): int
    {
        $word = $this->readWord($this->regs[self::REG_PC]);
        $this->regs[self::REG_PC] = ($this->regs[self::REG_PC] + 2) & 0xFFFF;

        return $word;
    }

    private function jumpIf(bool $condition): void
    {
        $target = $this->fetchWord();

        if ($condition) {
            $this->regs[self::REG_PC] = $target;
        }
    }

    private function readSourceOperand(int $mode, int $smode): int
    {
        return match ($mode) {
            0 => $this->readReg($smode),
            1 => $this->fetchWord(),
            2 => $this->readWord($this->readReg($smode)),
            default => $this->readWord($this->fetchWord()),
        };
    }

    private function readReg(int $id): int
    {
        return match ($id) {
            self::REG_AH => ($this->regs[self::REG_AX] >> 8) & 0xFF,
            self::REG_AL => $this->regs[self::REG_AX] & 0xFF,
            self::REG_BH => ($this->regs[self::REG_BX] >> 8) & 0xFF,
            self::REG_BL => $this->regs[self::REG_BX] & 0xFF,
            default => $this->regs[$id] & 0xFFFF,
        };
    }

    private function writeReg(int $id, int $val): void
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

    private function isByteReg(int $id): bool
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
        $this->flagN = ($r & 0x8000) !== 0;
    }
}
