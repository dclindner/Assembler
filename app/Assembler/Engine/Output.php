<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;
use App\Services\IntelHex;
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

    private function debugLog(string $message): void
    {
        if ($this->config->debug) {
            echo 'DEBUG: Output: ' . $message;
        }
    }

    public function output(): ParseResults
    {
        foreach($this->results->instructions as $instruction) {

            if ($instruction->type === InstructionType::INSTRUCTION) {
                $this->results->hexout[$instruction->address] = $instruction->encoding[0];
                if (array_key_exists(1, $instruction->encoding)) {
                    $this->results->hexout[$instruction->address + 2] = $instruction->encoding[1];
                }
            }

            if ($instruction->type === InstructionType::DATA) {
                $data = array_slice($instruction->operands, 1);
                // $this->debugLog("Processing Data Operands: " . \implode(" ", $data) . "\n");

                for($i = 0; $i < count($data); $i++) {
                    $value = $data[$i];
                    $word = 0;

                    if ($value->type === OperandType::DataByte) {
                        if (array_key_exists($i + 1, $data)) {
                            $word = $value->value | ($data[$i + 1]->value << 8);
                        } else {
                            $word = $value->value;
                        }
                        // $this->debugLog("Outputting Byte Value: " . $word . " to address/index: " . $instruction->address + $i . "\n");
                        $this->results->hexout[$instruction->address + $i] = $word;
                        $i++;
                    } elseif ($value->type === OperandType::DataWord) {
                        // $this->debugLog("Outputting Word Value: " . $value->value . " to address/index: " . $instruction->address + ($i << 1) . "\n");
                        $this->results->hexout[$instruction->address + ($i << 1)] = $value->value;
                    } elseif ($value->type === OperandType::DataString) {
                        $chunks = str_split($value->value, 2);
                        
                        $hexWords = array_map(function($chunk) {
                            // Get ASCII values for the characters
                            $char1 = ord($chunk[0]);
                            $char2 = isset($chunk[1]) ? ord($chunk[1]) : 0; // Pad with null byte if odd length
                            
                            $wordValue = ($char2 << 8) | $char1;
                            return $wordValue;
                        }, $chunks);

                        foreach($hexWords as $index => $word) {
                            // $this->debugLog("Outputting String Value: " . $word . " to address/index: " . $instruction->address + ($i << 1) + ($index << 1) . "\n");
                            $this->results->hexout[$instruction->address + ($i << 1) + ($index << 1)] = $word;
                        }
                    }
                }
            }
        }

        // Open HEX output file and truncate it.
        $hexfile = fopen($this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.o", "wb");

        if (!$hexfile) {
            throw new Exception("File ({$this->config->outputFileName}_16.o) could not be created.");
        }

        ksort ($this->results->hexout);

        $nextAddress = 0;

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

        IntelHex::convertBinFile($this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.o", $this->config->workingDirectory . "/" . $this->config->outputFileName . "_16.hex");

        return $this->results;
    }
}