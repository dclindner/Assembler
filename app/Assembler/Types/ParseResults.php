<?php

namespace App\Assembler\Types;

class ParseResults
{
    /** @var array<string> */
    public array $listing;

    public string $state;

    /** @var array<Label> */
    public array $labels;

    /** @var array<Instruction> */
    public array $instructions;

    /** @var array<Instruction> */
    public array $data;

    /** @var array<string> */
    public array $directives;

    public array $hexout;

    public int $errors;
    public ParseStatus $status;

    public function __construct()
    {
        $this->listing = [];
        $this->state = "";
        $this->directives = [];
        $this->labels = [];
        $this->instructions = [];
        $this->data = [];
        $this->errors = 0;
        $this->status = ParseStatus::NoErrors;
        $this->hexout = [];
    }

    public function __toString()
    {
        $output = "Assembler Results\n";
        $output .= "State: {$this->state}\n";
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