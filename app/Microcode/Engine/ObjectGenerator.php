<?php

namespace App\Microcode\Engine;

use App\Microcode\Types\ControlWords;
use Exception;

class ObjectGenerator
{
    private array $rawOutput;
    private array $romMap;

    public function __construct(private string $outputDirectory, private bool $raw, private bool $debug = false)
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

        // dump($this->romMap);
        return "";
    }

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

    private function generateRom(): void
    {
        $this->romMap = [];

        foreach($this->rawOutput as $address => $micro) {
            $this->romMap[$address >> 8][$micro["address"] % 256] = [
                "opCode" => $micro["opCode"],
                "mode" => $micro["mode"],
                "step" => $micro["step"],
                "address" => $micro["address"] % 256,
                "highWord" => $micro["highWord"],
                "lowWord" =>$micro["lowWord"],
            ];
        }
    }

    private function outputFiles(): void
    {
        foreach($this->romMap as $rom => $map) {
            // Open ROM output file and truncate it.
            $romFileL = fopen("{$this->outputDirectory}/rom_{$rom}_L.o", "w");

            if (!$romFileL) {
                throw new Exception("File (rom_{$rom}_L.o) could not be created.");
            }

            $nextAddress = 0;

            foreach($map as $address => $code) {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for($i = $nextAddress; $i < $address; $i++) {
                        if ($this->debug) {
                            fwrite($romFileL, "{$i} - 0000\n");
                        } else {
                            fwrite($romFileL, "0000\n");
                        }
                    }
                }

                if ($this->debug) {
                    fwrite($romFileL, "{$address} - " . sprintf("%04x", $code['lowWord']) . "\n" );
                } else {
                    fwrite($romFileL, sprintf("%04x", $code['lowWord']) . "\n" );
                }
                $nextAddress = $address + 1;
            }

            fclose($romFileL);

            $romFileH = fopen("{$this->outputDirectory}/rom_{$rom}_H.o", "w");

            if (!$romFileH) {
                throw new Exception("File (rom_{$rom}_H.o) could not be created.");
            }

            $nextAddress = 0;

            foreach($map as $address => $code) {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for($i = $nextAddress; $i < $address; $i++) {
                        if ($this->debug) {
                            fwrite($romFileH, "{$i} - 0000\n");
                        } else {
                            fwrite($romFileH, "0000\n");
                        }
                    }
                }

                if ($this->debug) {
                    fwrite($romFileH, "{$address} - " . sprintf("%04x", $code['highWord']) . "\n" );
                } else {
                    fwrite($romFileH, sprintf("%04x", $code['highWord']) . "\n" );
                }
                $nextAddress = $address + 1;
            }

            fclose($romFileH);
        }
    }
}
