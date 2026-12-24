<?php

declare(strict_types=1);

use App\Assembler\Types\AddressMode;
use App\Assembler\Types\OpCode;

/** @return array<array{instruction: string, encoded: array<int>}> */
dataset('opcodes-register-immediate', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $mnemonic => $values) {
        $opcode = OpCode::fromMnemonic($mnemonic);

        if (! $opcode) {
            continue;
        }

        if ($opcode->requiredOperands > 2) {
            continue;
        }

        if ($opcode->embed) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (! in_array(AddressMode::Register, $opcode->dmode)) {
            continue;
        }

        if (! in_array(AddressMode::Immediate, $opcode->smode)) {
            continue;
        }

        $instruction .= ' Ax, #0x0002';

        $result[$instruction] = [
            'instruction' => $instruction,
            'encoded' => [
                (($opcode->code << 8) | (0b01 << 14) | ($opcode->scode ? ($opcode->scode << 4) : 0x00)),
                0x0002,
            ],
        ];
    }

    return $result;
});

/** @return array<array{instruction: string, encoded: array<int>}> */
dataset('opcodes-register-register', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $mnemonic => $values) {
        $opcode = OpCode::fromMnemonic($mnemonic);

        if (! $opcode) {
            continue;
        }

        if ($opcode->embed) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (! in_array(AddressMode::Register, $opcode->dmode)) {
            continue;
        }

        if (! in_array(AddressMode::Register, $opcode->smode)) {
            continue;
        }

        $instruction .= ' Ax, Bx';

        $result[$instruction] = [
            'instruction' => $instruction,
            'encoded' => [
                (($opcode->code << 8) | (0x01 << 4) | 0x00),
            ],
        ];
    }

    return $result;
});

/** @return array<array{instruction: string, encoded: array<int>}> */
dataset('opcodes-register-embed-immediate', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $mnemonic => $values) {
        $opcode = OpCode::fromMnemonic($mnemonic);

        if (! $opcode) {
            continue;
        }

        if (! $opcode->embed) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (! in_array(AddressMode::Register, $opcode->dmode)) {
            continue;
        }

        if (! in_array(AddressMode::Immediate, $opcode->smode)) {
            continue;
        }

        $instruction .= ' Ax, #0x0002';

        $result[$instruction] = [
            'instruction' => $instruction,
            'encoded' => [
                (($opcode->code << 8) | (0b01 << 14) | (0x0002 << 4) | 0x00),
            ],
        ];
    }

    return $result;
});

/** @return array<array{instruction: string, encoded: array<int>}> */
dataset('opcodes-register-embed-implied', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $mnemonic => $values) {
        $opcode = OpCode::fromMnemonic($mnemonic);

        if (! $opcode) {
            continue;
        }

        if (! $opcode->embed) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (! in_array(AddressMode::Register, $opcode->dmode)) {
            continue;
        }

        $instruction .= ' Ax';

        $result[$instruction] = [
            'instruction' => $instruction,
            'encoded' => [
                (($opcode->code << 8) | (0x0001 << 4) | 0x00),
            ],
        ];
    }

    return $result;
});

/** @return array<array{instruction: string, encoded: array<int>}> */
dataset('opcodes-notApplicable-Immediate', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $mnemonic => $values) {
        $opcode = OpCode::fromMnemonic($mnemonic);

        if (! $opcode) {
            continue;
        }

        if ($opcode->scode) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (! in_array(AddressMode::NotApplicable, $opcode->dmode)) {
            continue;
        }

        if (! in_array(AddressMode::Immediate, $opcode->smode)) {
            continue;
        }

        $instruction .= ' #0x0200';

        $result[$instruction] = [
            'instruction' => $instruction,
            'encoded' => [
                (($opcode->code << 8) | (0b01 << 14) | ($opcode->dcode ?: 0x00)),
                0x0200,
            ],
        ];
    }

    return $result;
});
