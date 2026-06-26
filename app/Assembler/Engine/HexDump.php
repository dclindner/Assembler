<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;

/**
 * Output Class
 * This class is responsible for creating the hex dump of the code created during the assembly process
 * and dumping it to the console.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class HexDump
{
    public function __construct(private ParseResults $results, private bool $raw = false)
    {
        $this->results->state = "Dumping";
    }

    public function hexDump(): void
    {
        echo "\n----------------\n";
        echo "Hex Dump Output:\n";
        echo "----------------\n";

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