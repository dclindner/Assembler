<?php

declare(strict_types=1);

namespace App\Assembler\Types;

/**
 * ParseResults: Container for assembler action results.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class ParseResults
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

    /** @var array<int,string> */
    public array $imports;

    /** @var array<int,int> */
    public array $hexout;

    public int $errors;

    public function __construct()
    {
        $this->data = [];
        $this->directives = [];
        $this->errors = 0;
        $this->imports = [];
        $this->inputFile = "";
        $this->instructions = [];
        $this->labels = [];
        $this->listing = [];
        $this->outputFileName = "";
        $this->state = "";
        $this->workingDirectory = "";
    }

    public function __toString(): string
    {
        $output = "\nAssembler Results:\n";
        $output .= "------------------\n";
        $output .= "State: {$this->state}\n";

        $output .= "Input File: {$this->inputFile}\n";
        $output .= "Output File: {$this->outputFileName}\n";
        $output .= "Working Directory: {$this->workingDirectory}\n";

        $output .= "\nDirectives:\n";
        foreach ($this->directives as $directive) {
            $output .= "- " . $directive . "\n";
        }

        $output .= "\nImport Files:\n";
        foreach ($this->imports as $localId => $import) {
            $output .= "- " . $import . " (Local Id: " . $localId . ")\n";
        }
        
        $flatArray = [];
        foreach ($this->labels as $type => $scopeIdArray) {
            foreach ($scopeIdArray as $labels) {
                foreach ($labels as $label) {
                    $flatArray[] = $label;
                }
            }
        }

        $output .= "\nLabels:\n";
        foreach ($flatArray as $label) {
            $output .= "- " . $label . "\n";
        }

        $output .= "\nInstructions:\n";
        foreach ($this->instructions as $instruction) {
            $output .= "- " . $instruction . "\n";
        }

        $output .= "\nData:\n";
        foreach ($this->data as $data) {
            $output .= "- " . $data . "\n";
        }
        
        $output .= "------------------\n";

        return $output;
    }
}