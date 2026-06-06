<?php

namespace App\Assembler\Types;

class ParseResults
{
    public array $tokens;

    public array $labels;

    public array $instructions;

    public array $directives;

    public function __construct()
    {
        $this->directives = [];
        $this->tokens = [];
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
        $output .= "Tokens:\n";
        foreach ($this->tokens as $token) {
            $output .= "- " . $token . "\n";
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