<?php

namespace App\Assembler\Engine;

use App\Assembler\Contracts\ParserCommands;
use App\Assembler\Types\Operand;
use App\Assembler\Types\ParseResults;

class Parser implements ParserCommands
{
    private string $currentToken;

    private int $currentLine;

    private int $currentColumn;

    private array $lines;

    private int $lineCount;

    public ParseResults $results;

    public function __construct()
    {
        $this->currentToken = '';
        $this->currentLine = 1;
        $this->currentColumn = 1;
        $this->lines = [];
        $this->lineCount = 0;
        $this->results = new ParseResults();
    }

    public function parse(string $fileContents): void
    {
        echo "Processing file:\n";
        // echo $fileContents;

        $this->getLines($fileContents);

        while ($this->currentLine < $this->lineCount + 1) {

            if ($this->skip()) {
                continue;
            }

            // Check for Directives
            if ($this->processDirectives()) {
                continue;
            }

            // Check for Labels
            if ($this->processLabels()) {
                continue;
            }
                        
            echo "Line {$this->currentLine}: {$this->lines[$this->currentLine - 1]}\n";

            $this->parseInstruction($this->lines[$this->currentLine - 1]);
            $this->currentLine++;
        }

        echo "Parsing complete.\n";
        echo $this->results;
    }

    private function getLines(string $contents): void
    {
        $this->lines = explode("\n", $contents);
        $this->lineCount = count($this->lines);
    }

    private function processLabels(): bool
    {
        if (str_ends_with($this->lines[$this->currentLine - 1], ':')) {
            // Handle Labels
            echo "Label found: {$this->lines[$this->currentLine - 1]}\n";
            $label = rtrim($this->lines[$this->currentLine - 1], ':');
            if (!empty($label)) {
                $this->currentToken = new Instruction();
            }
            $this->results->labels[] = $label;

            $this->currentLine++;
            return true;
        }

        return false;
    }

    private function processDirectives(): bool
    {
        if (str_starts_with($this->lines[$this->currentLine - 1], '.')) {
            // Handle Directives
            echo "Directive found: {$this->lines[$this->currentLine - 1]}\n";
            $this->results->directives[] = $this->lines[$this->currentLine - 1];
            $this->currentLine++;
            return true;
        }

        return false;
    }


    private function skip(): bool
    {
        // Strip Whitespace
        $this->lines[$this->currentLine - 1] = trim($this->lines[$this->currentLine - 1]);

        // Skip Empty Lines
        if (empty($this->lines[$this->currentLine - 1])) {
            $this->currentLine++;
            return true;
        }

        // Skip Comments
        if (str_starts_with($this->lines[$this->currentLine - 1], '//')) {
            $this->currentLine++;
            return true;
        }

        // Skip Inline Comments
        if (str_contains($this->lines[$this->currentLine - 1], '//')) {
            $this->lines[$this->currentLine - 1] = trim(explode('//', $this->lines[$this->currentLine - 1])[0]);
        }

        // Skip Multiline Comments
        if (str_starts_with($this->lines[$this->currentLine - 1], '/*')) {
            while (!str_contains($this->lines[$this->currentLine - 1], '*/')) {
                if ($this->currentLine > $this->lineCount) {
                    echo "Error: Unclosed multiline comment.\n";
                    return true;
                }
                $this->currentLine++;
            }
            $this->currentLine++;
            return true;
        }

        return false;
    }

    private function parseInstruction(string $line): void
    {
        echo "Parsing instruction: {$line}\n";
        $this->results->instructions[] = $line;
    }

    private function parseImmediateValue(string $token): Operand
    {
        // if (str_starts_with($token, '0x')) {
        //     return new Operand();
        // } elseif (str_starts_with($token, '0b')) {
        //     return bindec($token);
        // } else {
        //     return intval($token);
        // }
    }
}