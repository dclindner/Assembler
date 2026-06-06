<?php

namespace App\Assembler\Types;

class OpCode
{
    public string $mnemonic;
    public int $code;

    public function __construct(string $mnemonic, int $code)
    {
        $this->mnemonic = $mnemonic;
        $this->code = $code;
    }

    public function __toString()
    {
        return "OpCode(mnemonic: {$this->mnemonic}, code: {$this->code})";
    }
}