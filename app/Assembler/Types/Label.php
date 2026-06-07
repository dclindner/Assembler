<?php

namespace App\Assembler\Types;

class Label
{

    public function __construct(public string $value = "", public int $address = 0)
    {
    }

    public function __toString()
    {
        return "Label(value: {$this->value}, address: 0x" . dechex($this->address) . " ";
    }
}