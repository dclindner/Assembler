<?php

namespace App\Microcode\Engine;

use App\Microcode\Types\ControlWords;
use Exception;

class ObjectGenerator
{
    private array $rawOutput;
    private array $romMap;

    public function __construct(private string $outputDirectory, private int $romSize, private bool $raw, private bool $debug = false)
    {
    }

    /**
     * Build the ROM Maps for the Microcode Instructions
     *
     * @return string
     */
    public function generate(): string
    {

        $this->generateRaw();

        $this->generateRom();

        $this->outputFiles();

        return "";
    }

    /**
     * Generates the Raw Microcode Data Array.
     *
     * @return void
     */
    private function generateRaw(): void
    {
        $this->rawOutput = [];

        foreach(ControlWords::$controlWords as $mnemonic => $opcode) {
            foreach($opcode['modes'] as $mode => $steps) {
                foreach($steps['steps'] as $step => $control) {
                    $mc_address = ($opcode['opcode'] << 3) | ($mode << 9) | $step;
                    $cw_high = ($control & 0xffff0000) >> 16;
                    $cw_low = $control & 0xffff;

                    $this->rawOutput[$mc_address] = [
                        "opCode" => $mnemonic,
                        "mode" => $mode,
                        "step" => $step,
                        "address" => $mc_address,
                        "highWord" => $cw_high,
                        "lowWord" =>$cw_low,
                    ];
                }
            }
        }

        ksort($this->rawOutput);
    }

    /**
     * Structures the Raw Microcode Data Array into Rom Sized Blocks
     *
     * @return void
     */
    private function generateRom(): void
    {
        $this->romMap = [];

        $bitShifts = strlen(\decbin($this->romSize)) - 1;

        foreach($this->rawOutput as $address => $micro) {
            $this->romMap[$address >> $bitShifts][$micro["address"] % $this->romSize] = [
                "opCode" => $micro["opCode"],
                "mode" => $micro["mode"],
                "step" => $micro["step"],
                "address" => $micro["address"] % $this->romSize,
                "highWord" => $micro["highWord"],
                "lowWord" =>$micro["lowWord"],
            ];
        }
    }

    /**
     * Generates the Output ROM Files.
     *
     * @return void
     */
    private function outputFiles(): void
    {
        foreach($this->romMap as $rom => $map) {
            // Open ROM output file and truncate it.
            $romFile = fopen("{$this->outputDirectory}/rom_{$rom}_L.o", "w");

            if (!$romFile) {
                throw new Exception("File (rom_{$rom}_L.o) could not be created.");
            }

            $word = "lowWord";

            $this->outputRomFile($romFile, $word, $map);

            fclose($romFile);

            // Create High File

            $romFile = fopen("{$this->outputDirectory}/rom_{$rom}_H.o", "w");

            if (!$romFile) {
                throw new Exception("File (rom_{$rom}_H.o) could not be created.");
            }

            $word = "highWord";

            $this->outputRomFile($romFile, $word, $map);

            fclose($romFile);
        }
    }

    private function outputRomFile(mixed $romFile, string $word, array $map): void
    {
        $nextAddress = 0;

        foreach($map as $address => $code) {
            // Check for address gaps
            if ($address > $nextAddress) {
                // Fill with Zero's
                for($i = $nextAddress; $i < $address; $i++) {
                    if ($this->debug) {
                        fwrite($romFile, "{$i} - 0000\n");
                    } else {
                        fwrite($romFile, "0000\n");
                    }
                }
            }

            if ($this->debug) {
                fwrite($romFile, "{$address} - " . sprintf("%04x", $code[$word]) . "\n" );
            } else {
                fwrite($romFile, sprintf("%04x", $code[$word]) . "\n" );
            }
            $nextAddress = $address + 1;
        }
    }
}
