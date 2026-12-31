<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use Stringable;

/**
 * AssemblerResults: Container for assembler action results.
 *
 * @copyright 2026 All Rights Reserved.>
 */
final class AssemblerResults implements Stringable
{
    public string $inputFile;

    public string $outputFileName;

    public string $workingDirectory;

    public string $state;

    /** @var array<string,array<int,array<string,Label>>> */
    public array $labels;

    /** @var array<Instruction> */
    public array $instructions;

    /** @var array<Instruction> */
    public array $data;

    /** @var array<string> */
    public array $directives;

    /** @var array<int,string> */
    public array $imports;

    /** @var array<int,array{id: int, count: int, extra: int, index: int}> */
    public array $fileLineMap;

    /** @var array<int,int> */
    public array $hexout;

    public int $errors;

    public function __construct()
    {
        $this->data = [];
        $this->directives = [];
        $this->errors = 0;
        $this->fileLineMap = [];
        $this->imports = [];
        $this->inputFile = '';
        $this->instructions = [];
        $this->labels = [];
        $this->outputFileName = '';
        $this->state = '';
        $this->workingDirectory = '';
    }

    /** @codeCoverageIgnore */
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
            $output .= '- '.$directive."\n";
        }

        $output .= "\nImport Files:\n";
        foreach ($this->imports as $localId => $import) {
            $output .= '- '.$import.' (Local Id: '.$localId.")\n";
        }

        $output .= "\nFile Line Map:\n";
        foreach ($this->fileLineMap as $map) {
            $output .= '- Local Id: '.$map['id'].' - Count: '.$map['count'].', Extra: '.$map['extra'].', Index: '.$map['index']."\n";
        }

        $flatArray = [];
        foreach ($this->labels as $scopeIdArray) {
            foreach ($scopeIdArray as $labels) {
                foreach ($labels as $label) {
                    $flatArray[] = $label;
                }
            }
        }

        $output .= "\nLabels:\n";
        foreach ($flatArray as $label) {
            $output .= '- '.$label."\n";
        }

        $output .= "\nInstructions:\n";
        foreach ($this->instructions as $instruction) {
            $output .= '- '.$instruction."\n";
        }

        $output .= "\nData:\n";
        foreach ($this->data as $data) {
            $output .= '- '.$data."\n";
        }

        $output .= "------------------\n";

        return $output;
    }
}
