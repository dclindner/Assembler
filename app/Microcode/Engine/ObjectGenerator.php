<?php

declare(strict_types=1);

namespace App\Microcode\Engine;

use const PATHINFO_FILENAME;

use App\Microcode\Types\ControlWords;
use App\Services\IntelHex;
use Exception;

use function decbin;
use function file_exists;
use function pathinfo;
use function unlink;

/**
 * Object Generator - Generates Microcode Files.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
class ObjectGenerator
{
    /** @var array<int,array{
     *       opCode: string,
     *       mode: int,
     *       step: int,
     *       address: int,
     *       raw: int,
     *       highWord: int,
     *       lowWord: int
     *   }
     * >
     */
    private array $rawOutput;

    /** @var array<int,array<int,array{
     *       opCode: string,
     *       mode: int,
     *       step: int,
     *       address: int,
     *       raw: int,
     *       highWord: int,
     *       lowWord: int
     *   }
     * >>
     */
    private array $romMap;

    public function __construct(private readonly string $outputDirectory, private readonly int $romSize, private readonly int $romwidth, private readonly bool $debug = false)
    {
        $this->rawOutput = [];
        $this->romMap = [];
    }

    /**
     * Build the ROM Maps for the Microcode Instructions
     */
    public function generate(): string
    {
        $this->cleanUpFiles();

        $this->generateRaw();

        $this->generateRom();

        if ($this->romwidth === 16) {
            $this->outputFiles16();
        } else {
            $this->outputFiles32();
        }

        $this->generateHexFiles();

        return '';
    }

    /**
     * Clean Up Files
     * Remove all .hex files from the output directory.
     */
    private function cleanUpFiles(): void
    {
        $files = glob("{$this->outputDirectory}/rom*.hex");

        if (! is_array($files) || count($files) > 15) {
            return;
        }

        foreach ($files as $file) {
            if (file_exists($file)) {
                if (unlink($file)) {
                    echo "Old .hex file {$file} deleted.\n";
                } else {
                    echo "Unable to delete file {$file}.  Permission denied.\n";
                }
            }
        }
    }

    /**
     * Generates the Raw Microcode Data Array.
     */
    private function generateRaw(): void
    {
        foreach (ControlWords::$controlWords as $mnemonic => $opcode) {
            foreach ($opcode['modes'] as $mode => $steps) {
                foreach ($steps['steps'] as $step => $control) {
                    $mc_address = ($opcode['opcode'] << 3) | ($mode << 9) | $step;
                    $cw_high = ($control & 0xFFFF0000) >> 16;
                    $cw_low = $control & 0xFFFF;

                    $this->rawOutput[$mc_address] = [
                        'opCode' => $mnemonic,
                        'mode' => $mode,
                        'step' => $step,
                        'address' => $mc_address,
                        'raw' => $control,
                        'highWord' => $cw_high,
                        'lowWord' => $cw_low,
                    ];
                }
            }
        }

        ksort($this->rawOutput);
    }

    /**
     * Structures the Raw Microcode Data Array into Rom Sized Blocks
     */
    private function generateRom(): void
    {
        $bitShifts = mb_strlen(decbin($this->romSize)) - 1;

        foreach ($this->rawOutput as $address => $micro) {
            $this->romMap[$address >> $bitShifts][$micro['address'] % $this->romSize] = [
                'opCode' => $micro['opCode'],
                'mode' => $micro['mode'],
                'step' => $micro['step'],
                'address' => $micro['address'] % $this->romSize,
                'raw' => $micro['raw'],
                'highWord' => $micro['highWord'],
                'lowWord' => $micro['lowWord'],
            ];
        }
    }

    /**
     * Generates the Output ROM Files for 16-bit Data Paths.
     */
    private function outputFiles16(): void
    {
        foreach ($this->romMap as $rom => $map) {
            // Open ROM output file and truncate it.
            $romFile = fopen("{$this->outputDirectory}/rom_{$rom}_L.o", 'w');

            if (! $romFile) {
                throw new Exception("File (rom_{$rom}_L.o) could not be created.");
            }

            $word = 'lowWord';

            $this->outputRomFile($romFile, $word, $map, 16);

            fclose($romFile);

            // Create High File

            $romFile = fopen("{$this->outputDirectory}/rom_{$rom}_H.o", 'w');

            if (! $romFile) {
                throw new Exception("File (rom_{$rom}_H.o) could not be created.");
            }

            $word = 'highWord';

            $this->outputRomFile($romFile, $word, $map, 16);

            fclose($romFile);
        }
    }

    /**
     * Generates the Output ROM Files for 32-bit Data Paths.
     */
    private function outputFiles32(): void
    {
        foreach ($this->romMap as $rom => $map) {
            // Open ROM output file and truncate it.
            $romFile = fopen("{$this->outputDirectory}/rom_{$rom}_32.o", 'wb');

            if (! $romFile) {
                throw new Exception("File (rom_{$rom}_32.o) could not be created.");
            }

            $word = 'raw';

            $this->outputRomFile($romFile, $word, $map, 32);

            fclose($romFile);

        }
    }

    /**
     * General Function to create the output Rom Files.
     *
     * @param  resource  $romFile
     * @param array<int,array{
     *       opCode: string,
     *       mode: int,
     *       step: int,
     *       address: int,
     *       raw: int,
     *       highWord: int,
     *       lowWord: int
     *   }> $map
     */
    private function outputRomFile(mixed $romFile, string $word, array $map, int $romwidth): void
    {
        $nextAddress = 0;
        $numBytes = $romwidth / 8;

        foreach ($map as $address => $code) {
            if ($this->debug) {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for ($i = $nextAddress; $i < $address; $i++) {
                        fwrite($romFile, "{$i} - ".($romwidth === 16 ? '0000' : '00000000')."\n");
                    }
                }

                fwrite($romFile, "{$address} - ".sprintf($romwidth === 16 ? '%04x' : '%08x', $code[$word])."\n");
            } else {
                // Check for address gaps
                if ($address > $nextAddress) {
                    // Fill with Zero's
                    for ($i = $nextAddress; $i < $address; $i++) {
                        fwrite($romFile, (string) hex2bin($romwidth === 16 ? '0000' : '00000000'));
                    }
                }

                $rawOutput = (string) hex2bin(sprintf('%08x', $code[$word]));

                for ($i = $numBytes - 1; $i >= 0; $i--) {
                    fwrite($romFile, $rawOutput[$i]);
                }
            }

            $nextAddress = $address + 1;
        }
    }

    /**
     * Generate Hex files for all .o files located in the output directory.
     */
    private function generateHexFiles(): void
    {
        $files = glob("{$this->outputDirectory}/rom*.o");

        if (! \is_array($files)) {
            return;
        }

        foreach ($files as $file) {
            $basename = pathinfo($file, PATHINFO_FILENAME);

            $srcFile = $this->outputDirectory.'/'.$basename.'.o';
            $tgtFile = $this->outputDirectory.'/'.$basename.'.hex';

            IntelHex::convertBinFile($srcFile, $tgtFile);

            echo "File {$tgtFile} created.\n";
        }
    }
}
