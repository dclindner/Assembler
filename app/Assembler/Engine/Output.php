<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;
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
    public function __construct(private ParseResults $results, private string|null $outputFilename = "", private bool $debug = false)
    {
        $this->results->state = "Outputting";
    }

    private function debugLog(string $message): void
    {
        if ($this->debug) {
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
                $this->debugLog("Processing Data Operands: " . \implode(" ", $data) . "\n");

                for($i = 0; $i < count($data); $i++) {
                    $value = $data[$i];
                    $word = 0;

                    if ($value->type === OperandType::DataByte) {
                        if (array_key_exists($i + 1, $data)) {
                            $word = $value->value | ($data[$i + 1]->value << 8);
                        } else {
                            $word = $value->value;
                        }
                        $this->debugLog("Outputting Byte Value: " . $word . " to address/index: " . $instruction->address + $i . "\n");
                        $this->results->hexout[$instruction->address + $i] = $word;
                        $i++;
                    } elseif ($value->type === OperandType::DataWord) {
                        $this->debugLog("Outputting Word Value: " . $value->value . " to address/index: " . $instruction->address + ($i << 1) . "\n");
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
                            $this->debugLog("Outputting String Value: " . $word . " to address/index: " . $instruction->address + ($i << 1) + ($index << 1) . "\n");
                            $this->results->hexout[$instruction->address + ($i << 1) + ($index << 1)] = $word;
                        }
                    }
                }
            }
        }

        // Open HEX output file and truncate it.
        $hexfile = fopen("./tests/Files/asm/{$this->outputFilename}_16.o", "wb");

        if (!$hexfile) {
            throw new Exception("File ({$this->outputFilename}_16.o) could not be created.");
        }

        ksort ($this->results->hexout);

        $this->debugLog(implode(", ", $this->results->hexout));

        $nextAddress = 0;

        foreach($this->results->hexout as $address => $code) {
            if ($this->debug) {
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

        $this->convertBinFileToIntelHex16("./tests/Files/asm/base_16.o", "./tests/Files/asm/base_16.hex");

        return $this->results;
    }

    /**
     * Converts a raw binary file into a 16-bit Intel HEX file.
     *
     * @param string $inputBinFile  Path to the source raw binary file.
     * @param string $outputHexFile Path where the Intel HEX file should be saved.
     * @param int    $startAddr     Starting memory address (0x0000 to 0xFFFF).
     * @return bool True on success.
     * @throws Exception If files cannot be read/written or binary exceeds 16-bit limits.
     */
    function convertBinFileToIntelHex16(string $inputBinFile, string $outputHexFile, int $startAddr = 0): bool 
    {
        // 1. Validate input file exists and is readable
        if (!is_file($inputBinFile) || !is_readable($inputBinFile)) {
            throw new Exception("Cannot read input binary file: {$inputBinFile}");
        }

        // 2. Enforce 16-bit address space limit (max 64KB file size minus starting offset)
        $fileSize = filesize($inputBinFile);
        $currentAddr = $startAddr & 0xFFFF;
        
        if (($currentAddr + $fileSize) > 0x10000) {
            throw new Exception("Binary data exceeds the available 16-bit address space (max 64KB).");
        }

        // 3. Open input file for binary reading and output file for writing
        $inHandle = fopen($inputBinFile, 'rb');
        $outHandle = fopen($outputHexFile, 'wb');

        if (!$inHandle || !$outHandle) {
            if ($inHandle) fclose($inHandle);
            if ($outHandle) fclose($outHandle);
            throw new Exception("Failed to open file handles for processing.");
        }

        $chunkSize = 16; 
        $recordType = 0x00; // Data Record

        // 4. Stream and process the data in 16-byte chunks
        while (!feof($inHandle)) {
            $chunk = fread($inHandle, $chunkSize);
            
            // Break out if we reached EOF and no data was read
            if ($chunk === false || $chunk === '') {
                break;
            }

            $byteCount = strlen($chunk);
            $bytes = unpack('C*', $chunk);
            
            // Calculate Intel HEX checksum
            $sum = $byteCount + ($currentAddr >> 8) + ($currentAddr & 0xFF) + $recordType + array_sum($bytes);
            $checksum = (256 - ($sum % 256)) % 256;

            // Build the HEX data line
            $hexLine = sprintf(
                ":%02X%04X%02X%s%02X\r\n", 
                $byteCount, 
                $currentAddr, 
                $recordType, 
                bin2hex($chunk), 
                $checksum
            );

            fwrite($outHandle, $hexLine);
            $currentAddr += $byteCount;
        }

        // 5. Append the mandatory End of File Record (Type 01)
        fwrite($outHandle, ":00000001FF\r\n");

        // 6. Clean up file handles
        fclose($inHandle);
        fclose($outHandle);

        return true;
    }
}