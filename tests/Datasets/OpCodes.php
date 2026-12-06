<?php

declare(strict_types=1);

use App\Assembler\Types\AddressMode;
use App\Assembler\Types\OpCode;

/** @return string[] */
dataset('opcodes', function (): array {
    $result = [];

    foreach (OpCode::$mapping as $opcode => $values) {
        $opcode = OpCode::fromMnemonic($opcode);

        if (! $opcode) {
            continue;
        }

        $instruction = $opcode->mnemonic;

        if (in_array(AddressMode::Register, $opcode->dmode)) {
            $instruction .= ' Ax';
        } else {
            continue;
        }

        if (in_array(AddressMode::Immediate, $opcode->smode)) {
            $instruction .= ', #0x0002';
        } else {
            continue;
        }

        $result[] = $instruction;
    }

    return $result;
});
