<?php

namespace App\Assembler\Types;

use Illuminate\Support\Str;

class Label
{
    private string $id;

    public function __construct(
        public string $value = "", 
        public int $address = 0,
        public LabelType $type = LabelType::Local,
    )
    {
        $this->id = Str::uuid();
    }

    public function __toString()
    {
        return "Label(value: {$this->value}, type: {$this->type->name}, address: 0x" . dechex($this->address) . " ";
    }
}