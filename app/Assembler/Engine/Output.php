<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;
use App\Services\IntelHex;
use Closure;
use Exception;

/**
 * Output Class
 * This class is responsible for creating an Intel Hex file for the code created during the assembly process.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Output
{
    public function __construct(private ParseResults $results, private Config $config)
    {
        $this->results->state = "Outputting";
    }

    
    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     * @return void
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->config->debug) {
            $message = $provider();
            echo 'DEBUG: Output: ' . $message;
        }
    }

    public function output(): ParseResults
    {
        //
        // Coalesce encoded instructions & data into an array, sorted by address.
        //
        $this->debugLog(fn() => "Beginning Output Array Process.\n");

        foreach($this->results->instructions as $instruction) {

            if ($instruction->type === InstructionType::INSTRUCTION) {
                if (array_key_exists(0, $instruction->encoding) && !\is_null($instruction->address)) {
                    $this->results->hexout[$instruction->address] = $instruction->encoding[0];
                } else {
                    throw new Exception("No Encoding values present.\n" . $instruction);
                }
                if (array_key_exists(1, $instruction->encoding)) {
                    $this->results->hexout[$instruction->address + 2] = $instruction->encoding[1];
                }
            }

            if ($instruction->type === InstructionType::DATA) {
                $current_address = $instruction->address;
                $funnel = $instruction->encoding;

                $this->debugLog(fn() => "Byte Funnel: " . \implode("|", \array_map(fn($byte) => sprintf("0x%02x", $byte), $funnel)) . "\n");

                for ($i = 0; $i < count($funnel); $i++) {
                    if (array_key_exists($i + 1, $funnel)) {
                        $word = $funnel[$i] | ($funnel[$i + 1] << 8);
                    } else {
                        throw new Exception("Odd number of bytes in data operands.");
                    }

                    $this->debugLog(fn() => "Writing Word value: " . \sprintf("0x%04x", $word) . " to address: " . \sprintf("0x%04x", $current_address + $i) . "\n");
                    $this->results->hexout[$current_address + $i] = $word;
                    $i++;
                }
            }
        }

        //
        // Open target object file, truncating it should it be an existing file.
        //
        $targetObjectFile = $this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.bin";
        $hexfile = fopen($targetObjectFile, "wb");

        if (!$hexfile) {
            $this->debugLog(fn() => "Unable to open target file: " . $targetObjectFile . "\n");
            throw new Exception("File ({$this->config->outputFileName}_16.bin) could not be created.");
        }

        ksort ($this->results->hexout);

        $nextAddress = 0;
        
        $this->debugLog(fn() => "Creating BIN File: {$targetObjectFile}\n");

        foreach($this->results->hexout as $address => $code) {
            if ($this->config->debug) {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for($i = $nextAddress; $i < $address; $i += 2) {
                        fwrite($hexfile, "{$i} - " . "0000" . "\n");
                    }
                }

                fwrite($hexfile, "{$address} - " . sprintf("%04x", $code) . "\n" );
            } else {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for($i = $nextAddress; $i < $address; $i += 2) {
                        fwrite($hexfile, (string) hex2bin("0000"));
                    }
                }

                $rawOutput = (string) hex2bin(sprintf("%04x", $code));

                for($i = 1; $i >= 0; $i--) {
                    fwrite($hexfile, $rawOutput[$i]);
                }
            }

            $nextAddress = $address + 2;
        }

        fclose($hexfile);

        $this->debugLog(fn() => "Creating HEX Output File: " . $this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.hex\n");
        IntelHex::convertBinFile($this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.bin", $this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.hex");

        return $this->results;
    }
}