<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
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
class Output
{
    public function __construct(private ParseResults $results, private Config $config)
    {
        $this->results->state = "Outputting";
    }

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
                $this->results->hexout[$instruction->address] = $instruction->encoding[0];
                if (array_key_exists(1, $instruction->encoding)) {
                    $this->results->hexout[$instruction->address + 2] = $instruction->encoding[1];
                }
            }

            if ($instruction->type === InstructionType::DATA) {
                $data = array_slice($instruction->operands, 1);
                $this->debugLog(fn() => "Processing Data Operands: " . \implode(", ", $data) . "\n");
                $current_address = $instruction->address;
                $funnel = [];

                for($i = 0; $i < count($data); $i++) {
                    $value = $data[$i];
                    $word = 0;

                    if ($value->type === OperandType::DataByte) {
                        $byte = $value->value;
                        $funnel[] = $byte;
                    } elseif ($value->type === OperandType::DataWord) {
                        $funnel[] = $value->value & 0xFF;
                        $funnel[] = ($value->value & 0xFF00) >> 8;
                    } elseif ($value->type === OperandType::DataString) {
                        $chunks = str_split($value->value);
                        
                        for ($c = 0; $c < count($chunks); $c++) {
                            $funnel[] = ord($chunks[$c]);
                        }
                    }
                }

                $this->debugLog(fn() => "Byte Funnel: " . implode("|", $funnel) . "\n");

                for ($i = 0; $i < count($funnel); $i++) {
                    if (array_key_exists($i + 1, $funnel)) {
                        $word = $funnel[$i] | ($funnel[$i + 1] << 8);
                    } else {
                        throw new Exception("Odd number of bytes in data operands.");
                    }

                    $this->debugLog(fn() => "Writing Word value: " . \sprintf("0x%04x", $word) . " to address: " . \sprintf("0x%04x", $instruction->address + $i) . "\n");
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
                        fwrite($hexfile, hex2bin("0000"));
                    }
                }

                $rawOutput = hex2bin(sprintf("%04x", $code));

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