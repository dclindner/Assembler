<?php

namespace App\Assembler\Types;

class ParseResults
{
    public array $labels;

    public array $instructions;

    public array $directives;

    public function __construct()
    {
        $this->directives = [];
        $this->labels = [];
        $this->instructions = [];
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