<?php

namespace App\Assembler\Types;


/**
 * ParseResults: Container for assembler action results.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class ParseResults
{
    public string $inputFile;

    public string $outputFileName;

    public string $workingDirectory;

    /** @var array<string> */
    public array $listing;

    public string $state;

    /** @var array<string,array<int,array<string,Label>>>  */
    public array $labels;

    /** @var array<Instruction> */
    public array $instructions;

    /** @var array<Instruction> */
    public array $data;

    /** @var array<string> */
    public array $directives;

    /** @var array<int, string> */
    public array $imports;

    /** @var array<int,int> */
    public array $hexout;

    public int $errors;

    public function __construct()
    {
        $this->inputFile = "";
        $this->outputFileName = "";
        $this->workingDirectory = "";
        $this->listing = [];
        $this->state = "";
        $this->directives = [];
        $this->imports = [];
        $this->labels = [];
        $this->instructions = [];
        $this->data = [];
        $this->errors = 0;
    }

    public function __toString(): string
    {
        $output = "Assembler Results\n";
        $output .= "State: {$this->state}\n";

        $output .= "Input File: {$this->inputFile}\n";
        $output .= "Output File: {$this->outputFileName}\n";
        $output .= "Working Directory: {$this->workingDirectory}\n";

        $output .= "Directives:\n";
        foreach ($this->directives as $directive) {
            $output .= "- " . $directive . "\n";
        }

        $output .= "Imports:\n";
        foreach ($this->imports as $scopeId => $import) {
            $output .= "- " . $import . " (Include Id: " . $scopeId . ")\n";
        }
        
        $flatArray = [];
        foreach ($this->labels as $type => $scopeIdArray) {
            foreach ($scopeIdArray as $labels) {
                foreach ($labels as $label) {
                    $flatArray[] = $label;
                }
            }
        }

        $output .= "Labels:\n";
        foreach ($flatArray as $label) {
            $output .= "- " . $label . "\n";
        }

        $output .= "Instructions:\n";
        foreach ($this->instructions as $instruction) {
            $output .= "- " . $instruction . "\n";
        }

        return $output;
    }
}