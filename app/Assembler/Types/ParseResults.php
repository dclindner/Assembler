<?php

namespace App\Assembler\Types;

class ParseResults
{
    /** @var array<Label> */
    public array $labels;

    /** @var array<Instruction> */
    public array $instructions;

    /** @var array<Instruction> */
    public array $data;

    public array $directives;

    public int $errors;

    public ParseStatus $status;

    public function __construct()
    {
        $this->directives = [];
        $this->labels = [];
        $this->instructions = [];
        $this->data = [];
        $this->errors = 0;
        $this->status = ParseStatus::NoErrors;
    }

    public function __toString()
    {
        $output = "Parse Results:\n";
        $output .= "Directives:\n";

        foreach ($this->directives as $directive) {
            $output .= "- " . $directive . "\n";
        }

        $output .= "Labels:\n";
        foreach ($this->labels as $label) {
            $output .= "- " . $label . "\n";
        }

        $output .= "Instructions:\n";
        foreach ($this->instructions as $instruction) {
            $output .= "- " . $instruction . "\n";
        }

        return $output;    
    }
}