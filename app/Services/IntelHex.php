<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

/**
 * IntelHex
 * General service class to support Intel Hex File creation.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
class IntelHex
{
    /**
     * Converts a raw binary file into a 16-bit Intel HEX file.
     *
     * @param  string  $inputBinFile  Path to the source raw binary file.
     * @param  string  $outputHexFile  Path where the Intel HEX file should be saved.
     * @param  int  $startAddr  Starting memory address (0x0000 to 0xFFFF).
     * @return bool True on success.
     *
     * @throws Exception If files cannot be read/written or binary exceeds 16-bit limits.
     */
    public static function convertBinFile(string $inputBinFile, string $outputHexFile, int $startAddr = 0): bool
    {
        // 1. Validate input file exists and is readable
        if (! is_file($inputBinFile) || ! is_readable($inputBinFile)) {
            throw new Exception("Cannot read input binary file: {$inputBinFile}");
        }

        // 2. Enforce 16-bit address space limit (max 64KB file size minus starting offset)
        $fileSize = filesize($inputBinFile);
        $currentAddr = $startAddr & 0xFFFF;

        if (($currentAddr + $fileSize) > 0x10000) {
            throw new Exception('Binary data exceeds the available 16-bit address space (max 64KB).');
        }

        // 3. Open input file for binary reading and output file for writing
        $inHandle = fopen($inputBinFile, 'rb');
        $outHandle = fopen($outputHexFile, 'wb');

        if (! $inHandle || ! $outHandle) {
            if ($inHandle) {
                fclose($inHandle);
            }
            if ($outHandle) {
                fclose($outHandle);
            }
            throw new Exception('Failed to open file handles for processing.');
        }

        $chunkSize = 16;
        $recordType = 0x00; // Data Record

        // 4. Stream and process the data in 16-byte chunks
        while (! feof($inHandle)) {
            $chunk = fread($inHandle, $chunkSize);

            // Break out if we reached EOF and no data was read
            if ($chunk === false || $chunk === '') {
                break;
            }

            $byteCount = mb_strlen($chunk);
            $bytes = unpack('C*', $chunk);

            if ($bytes === false) {
                throw new Exception('IntelHex Output: unpack failure.');
            }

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
