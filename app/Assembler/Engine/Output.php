<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Types\Config;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;
use App\Services\IntelHex;
use Closure;
use Exception;

/**
 * Output Class
 * 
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

    /**
     * Output
     *
     * @return ParseResults
     */
    public function output(): ParseResults
    {
        $this->results->hexout = [];
        $this->encodeInstructions();

        ksort($this->results->hexout);

        $binaryFile = $this->config->workingDirectory
            . DIRECTORY_SEPARATOR
            . $this->config->outputFileName
            . '_16.bin';
            
        $this->debugLog(fn(): string => "Creating Binary Output File: {$binaryFile}\n");

        $this->writeBinaryFile($binaryFile);

        $hexFile = $this->config->workingDirectory
            . DIRECTORY_SEPARATOR
            . $this->config->outputFileName
            . '_16.hex';

        $this->debugLog(fn(): string => "Creating HEX Output File: {$hexFile}\n");
        IntelHex::convertBinFile($binaryFile, $hexFile);

        return $this->results;
    }

    /**
     * Encode Instructions
     * 
     * Orchestrates Instruction or Data Handling.
     *
     * @return void
     */
    private function encodeInstructions(): void
    {
        $this->debugLog(fn(): string => "Beginning Output Array Process.\n");

        foreach ($this->results->instructions as $instruction) {
            if ($instruction->isInstruction()) {
                $this->encodeInstruction($instruction);
            }
        }

        foreach($this->results->data as $data) {
            if ($data->isData()) {
                $this->encodeData($data);
            }
        }
    }

    /**
     * Encode Instruction
     * 
     * Encode individual instruction.
     *
     * @param Instruction $instruction
     * @return void
     */
    private function encodeInstruction(Instruction $instruction): void
    {
        if (!isset($instruction->encoding[0]) || $instruction->address === null) {
            throw new Exception("No encoding values present.\n" . $instruction);
        }

        $this->results->hexout[$instruction->address] = $instruction->encoding[0];

        if (isset($instruction->encoding[1])) {
            $this->results->hexout[$instruction->address + 2] = $instruction->encoding[1];
        }
    }

    /**
     * Encode Data
     *
     * @param Instruction $instruction
     * @return void
     */
    private function encodeData(Instruction $instruction): void
    {
        if ($instruction->address === null) {
            throw new Exception("Data instruction has no address.");
        }

        $funnel = $instruction->encoding;
        $funnelSize = count($funnel);

        $this->debugLog(
            fn(): string => "Byte Funnel: "
                . implode('|', array_map(
                    fn($byte): string => sprintf('0x%02x', $byte),
                    $funnel
                ))
                . "\n"
        );

        if ($funnelSize % 2 !== 0) {
            throw new Exception("Odd number of bytes in data operands.");
        }

        for ($index = 0; $index < $funnelSize; $index += 2) {
            $word = $funnel[$index] | ($funnel[$index + 1] << 8);
            $address = $instruction->address + $index;

            $this->debugLog(
                fn(): string => sprintf(
                    "Writing Word value: 0x%04x to address: 0x%04x\n",
                    $word,
                    $address
                )
            );

            $this->results->hexout[$address] = $word;
        }
    }

    /**
     * Write Binary File
     *
     * @param string $filename
     * @return void
     */
    private function writeBinaryFile(string $filename): void
    {
        $handle = fopen($filename, 'wb');

        if ($handle === false) {
            $this->debugLog(fn(): string => "Unable to open target file: {$filename}\n");
            throw new Exception("File could not be created: {$filename}");
        }

        try {
            $this->debugLog(fn(): string => "Creating BIN File: {$filename}\n");

            $nextAddress = 0;

            foreach ($this->results->hexout as $address => $code) {
                $this->writeGap($handle, $nextAddress, $address);
                $this->writeWord($handle, $address, $code);

                $nextAddress = $address + 2;
            }
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function writeGap($handle, int $startAddress, int $endAddress): void
    {
        for ($address = $startAddress; $address < $endAddress; $address += 2) {
            if ($this->config->debug) {
                fwrite($handle, "{$address} - 0000\n");
            } else {
                fwrite($handle, "\x00\x00");
            }
        }
    }

    /** @param resource $handle */
    private function writeWord($handle, int $address, int $code): void
    {
        if ($this->config->debug) {
            fwrite($handle, "{$address} - " . sprintf('%04x', $code) . "\n");
            return;
        }

        // Output words in little-endian order.
        fwrite(
            $handle,
            chr($code & 0xff) . chr(($code >> 8) & 0xff)
        );
    }
}