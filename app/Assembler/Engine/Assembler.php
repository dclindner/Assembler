<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Types\AssemblerResults;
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
final class Assembler
{
    public AssemblerResults $results;

    public function __construct(
        private readonly string $fileContents,
        private readonly Config $config,
    ) {
        // {--O|output} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug} {--R|print_results}
        $this->results = new AssemblerResults;
        $this->results->state = 'Init';
        $this->results->inputFile = $this->config->inputFile;
        $this->results->outputFileName = $this->config->outputFileName;
        $this->results->workingDirectory = $this->config->workingDirectory;

        // Set-up the first two import spaces.
        $this->results->imports[0] = '<Reserved> - Global Scope';
        $this->results->imports[1] = $this->config->inputFile;
    }

    /**
     * Assemble
     * 
     * Instantiate the Assembly process, orchestrating it through the three
     * foundational phases, and constructing the final output results.
     *
     * @return void
     */
    public function assemble(): void
    {
        // Instantiate and Run the Parser
        $parser = new Parser($this->results, $this->config);
        $this->results = $parser->parse($this->fileContents);

        echo '- Parsing process completed. '.($this->results->errors > 0 ? "With {$this->results->errors} Errors." : '')."\n";

        if ($this->results->errors > 0) {
            return;
        }

        // Resolve Addressing
        $resolver = new Resolver($this->results, $this->config);
        $this->results = $resolver->resolve();

        echo '- Resolving process completed. '.($this->results->errors > 0 ? "With {$this->results->errors} Errors." : '')."\n";

        if ($this->results->errors > 0) {
            return;
        }

        // Encode Instructions
        $encoder = new Encoder($this->results, $this->config);
        $this->results = $encoder->encode();

        echo '- Encoding process completed. '.($this->results->errors > 0 ? "With {$this->results->errors} Errors." : '')."\n";

        if ($this->results->errors > 0) {
            return;
        }

        // Handle Displaying Results; a listing of parsing, resolving and encoding results.
        if ($this->config->showResults) {
            echo $this->results;
            echo "\n";
        }

        // Create a listing of the fully encoded and addressed program.
        if ($this->config->printout) {
            $printer = new Printer($this->results, $this->config);
            $printer->print();
            echo "- Printing process completed. \n";
        }

        // Produce output object file.
        if ($this->config->output) {
            $output = new Output($this->results, $this->config);
            $this->results = $output->output();
            echo "- Output process completed. \n";
        }

        // Dump the machine code to output.
        if ($this->config->hexdump) {
            $hexdump = new HexDump($this->results, $this->config->raw);
            $hexdump->hexDump();
            echo "- Hex Dump process completed. \n";
        }
    }
}
