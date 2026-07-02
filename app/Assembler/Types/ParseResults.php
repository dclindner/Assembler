<?php

namespace App\Assembler\Types;

use App\Assembler\Handlers\LabelHandler;

/**
 * ParseResults: Container for assembler action results.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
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

    /** @var array<int, string> */
    public array $imports;

    public array $hexout;

    public int $errors;
    public ParseStatus $status;

    public function __construct()
    {
        $this->listing = [];
        $this->state = "";
        $this->directives = [];
        $this->imports = [];
        $this->labels = [];
        $this->instructions = [];
        $this->data = [];
        $this->errors = 0;
        $this->status = ParseStatus::NoErrors;
        $this->hexout = [];
    }

    public function __toString(): string
    {
        $output = "Assembler Results\n";
        $output .= "State: {$this->state}\n";
        $output .= "Directive:\n";

        foreach ($this->directives as $directive) {
            $output .= "- " . $directive . "\n";
        }

        $output .= "Imports:\n";
        foreach ($this->imports as $includeId => $import) {
            $output .= "- " . $import . " (Nesting Level: " . $includeId . ")\n";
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