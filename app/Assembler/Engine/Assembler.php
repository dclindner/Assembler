<?php

namespace App\Assembler\Engine;

/**
 * Assembler Class
 * This class manages the assembly process.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Assembler
{
    public function __construct(
        private string $fileContents,
        private string $outputFilename,
        private bool $printout,
        private bool $hexdump,
        private bool $raw,
        private bool $debug,
        private bool $print_results,
        private bool $listing
    )
    {
        //{--O|output=} {--P|printout} {--H|hexdump} {--W|raw} {--D|debug} {--R|print_results}
    }

    public function assemble()
    {
        // Instantiate and Run the Parser

        $parser = new Parser($this->debug, $this->print_results, $this->listing);
        $results = $parser->parse($this->fileContents);

        echo "- Parsing process completed. " . ($results->errors > 0 ? 'With Errors.' : '') . "\n";

        if ($results->errors > 0) {
            return;
        }

        // Resolve Addressing
        
        $loader = new Resolver($results, debug: $this->debug, print_results: $this->print_results);
        $results = $loader->resolver();

        echo '- Resolving process completed. ' . ($results->errors > 0 ? 'With Errors.' : '') . "\n";

        if ($results->errors > 0) {
            return;
        }

        // Encode Instructions

        $encoder = new Encoder($results, debug: $this->debug, print_results: $this->print_results);
        $results = $encoder->encode();

        echo '- Encoding process completed. ' . ($results->errors > 0 ? 'With Errors.' : '') . "\n";

        if ($results->errors > 0) {
            return;
        }

        // Printout the fully encoded and addressed program.

        if ($this->printout) {
            $printer = new Printer($results, debug: $this->debug);
            $printer->print();
        }

        // Dump the code to output.
        
        if ($this->hexdump) {
            $output = new Output($results, $this->outputFilename, $this->debug, $this->raw);
            $output->output();
        }
    }

}