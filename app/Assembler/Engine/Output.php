<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;

/**
 * Output Class
 * This class is responsible for creating the hex dump of the code created during the assembly process.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Output
{

    public function __construct(private ParseResults $results, private string|null $outputFilename = "", private bool $debug = false, private bool $raw = false)
    {
        $this->results->state = "Outputting";
    }

    public function output(): void
    {
        echo "\n----------------\n";
        echo "Hex Dump Output:\n";
        echo "----------------\n";

        foreach($this->results->instructions as $instruction) {

            if ($instruction->type === InstructionType::INSTRUCTION) {
                $this->results->hexout[$instruction->address] = $instruction->encoding[0];
                if (array_key_exists(1, $instruction->encoding)) {
                    $this->results->hexout[$instruction->address + 1] = $instruction->encoding[1];
                }
            }

            if ($instruction->type === InstructionType::DATA) {
                $data = array_slice($instruction->operands, 1);

                foreach($data as $index => $value) {
                    $this->results->hexout[$instruction->address + $index] = $value->value;
                }
            }
        }

        // Hex Dump
        foreach($this->results->hexout as $index => $value) {
            if (!$this->raw) {
                echo sprintf('%04x', $index) . ": ";
            }
            echo sprintf('%04x', $value) . "\n";
        }

        echo "----------------\n";

    }
}