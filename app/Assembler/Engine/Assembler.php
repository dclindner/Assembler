<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Types\Config;

/**
 * Assembler Class
 *
 * This class manages the assembly process.
 *
 * This assembler splits responsibilities across the Parser, Resolver and Encoder.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final readonly class Assembler
{
    public function __construct(
        private string $fileContents,
        private Config $config,
    ) {
        // {--O|output} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug} {--R|print_results}
    }

    public function assemble(): void
    {
        // Instantiate and Run the Parser
        $parser = new Parser($this->config);
        $results = $parser->parse($this->fileContents);

        echo '- Parsing process completed. '.($results->errors > 0 ? "With {$results->errors} Errors." : '')."\n";

        if ($results->errors > 0) {
            return;
        }

        // Resolve Addressing
        $resolver = new Resolver($results, $this->config);
        $results = $resolver->resolve();

        echo '- Resolving process completed. '.($results->errors > 0 ? "With {$results->errors} Errors." : '')."\n";

        if ($results->errors > 0) {
            return;
        }

        // Encode Instructions
        $encoder = new Encoder($results, $this->config);
        $results = $encoder->encode();

        echo '- Encoding process completed. '.($results->errors > 0 ? "With {$results->errors} Errors." : '')."\n";

        if ($results->errors > 0) {
            return;
        }

        // Handle Displaying Results; a listing of parsing, resolving and encoding results.
        if ($this->config->showResults) {
            echo $results;
            echo "\n";
        }

        // Create a listing of the fully encoded and addressed program.
        if ($this->config->printout) {
            $printer = new Printer($results, $this->config);
            $printer->print();
            echo "- Printing process completed. \n";
        }

        // Produce output object file.
        if ($this->config->output) {
            $output = new Output($results, $this->config);
            $results = $output->output();
            echo "- Output process completed. \n";
        }

        // Dump the machine code to output.
        if ($this->config->hexdump) {
            $hexdump = new HexDump($results, $this->config->raw);
            $hexdump->hexDump();
            echo "- Hex Dump process completed. \n";
        }
    }
}
