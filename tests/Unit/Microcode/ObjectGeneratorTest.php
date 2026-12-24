<?php

declare(strict_types=1);

use App\Assembler\Engine\Encoder;
use App\Assembler\Types\OpCode;
use App\Microcode\Engine\ObjectGenerator;
use App\Microcode\Types\ControlWords;

function createMicrocodeTempDirectory(): string
{
    $directory = sys_get_temp_dir()
        .DIRECTORY_SEPARATOR
        .'microcode-test-'.bin2hex(random_bytes(8));

    if (! mkdir($directory)) {
        throw new RuntimeException("Unable to create test directory: {$directory}");
    }

    return $directory;
}

function removeMicrocodeTempDirectory(string $directory): void
{
    $files = glob($directory.DIRECTORY_SEPARATOR.'*');

    if (is_array($files)) {
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    if (is_dir($directory)) {
        rmdir($directory);
    }
}

/**
 * @template T
 *
 * @param  callable(): T  $callback
 * @return T
 */
function withOutputBuffer(callable $callback, ?string &$capturedOutput = null): mixed
{
    $bufferLevel = ob_get_level();
    ob_start();

    try {
        $result = $callback();
        $capturedOutput = (string) ob_get_clean();

        return $result;
    } finally {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }
    }
}

test('generates 32-bit little-endian binary and Intel HEX files for active control words', function (): void {
    $directory = createMicrocodeTempDirectory();

    try {
        $generator = new ObjectGenerator($directory, 256, 32, false);
        $log = '';

        $result = withOutputBuffer(static fn (): string => $generator->generate(), $log);

        $rom0Bin = $directory.'/rom_0_32.o';
        $rom0Hex = $directory.'/rom_0_32.hex';
        $rom0Contents = file_get_contents($rom0Bin);
        $rom0HexContents = file_get_contents($rom0Hex);

        expect($result)->toBe('')
            ->and(is_file($rom0Bin))->toBeTrue()
            ->and(is_file($rom0Hex))->toBeTrue()
            ->and($rom0Contents)->toBeString()
            ->and($rom0HexContents)->toBeString()
            ->and($log)->toContain("File {$rom0Hex} created.\n");

        /** @var string $rom0Contents */
        /** @var string $rom0HexContents */
        $fetchStep0Address = (OpCode::FETCH << 3) | (Encoder::MODE_IMPLIED << 9) | ControlWords::STEP_0;
        $fetchStep1Address = (OpCode::FETCH << 3) | (Encoder::MODE_IMPLIED << 9) | ControlWords::STEP_1;
        $loadRegStep2Address = (OpCode::LOAD << 3) | (Encoder::MODE_REGISTER2REGISTER << 9) | ControlWords::STEP_2;

        $expectedFetchStep0 = pack('V', ControlWords::STORE_ADDRESS | ControlWords::OUTPUT_PC);
        $expectedFetchStep1 = pack('V', ControlWords::STORE_INSTRUCTION | ControlWords::OUTPUT_MEMORY | ControlWords::PC_COUNT);
        $expectedLoadRegStep2 = pack(
            'V',
            ControlWords::STORE_REGISTER | ControlWords::OUTPUT_REGISTER | ControlWords::BW | ControlWords::STEP_CLEAR
        );

        expect(mb_substr($rom0Contents, $fetchStep0Address * 4, 4, '8bit'))->toBe($expectedFetchStep0)
            ->and(mb_substr($rom0Contents, $fetchStep1Address * 4, 4, '8bit'))->toBe($expectedFetchStep1)
            ->and(mb_substr($rom0Contents, $loadRegStep2Address * 4, 4, '8bit'))->toBe($expectedLoadRegStep2)
            ->and($rom0HexContents)->toContain(bin2hex($expectedFetchStep0.$expectedFetchStep1))
            ->and($rom0HexContents)->toEndWith(":00000001FF\r\n");

        $haltEntry = ControlWords::$controlWords['halt'];
        $haltAddress = ($haltEntry['opcode'] << 3) | (Encoder::MODE_IMPLIED << 9) | ControlWords::STEP_2;
        $haltRomIndex = $haltAddress >> 8;
        $haltOffset = $haltAddress % 256;
        $haltRomContents = file_get_contents("{$directory}/rom_{$haltRomIndex}_32.o");

        expect($haltRomContents)->toBeString();
        /** @var string $haltRomContents */
        expect(mb_substr($haltRomContents, $haltOffset * 4, 4, '8bit'))->toBe(pack('V', ControlWords::HALT));
    } finally {
        removeMicrocodeTempDirectory($directory);
    }
});

test('splits microcode across ROM banks and zero-fills address gaps in 32-bit binary mode', function (): void {
    $directory = createMicrocodeTempDirectory();
    $originalControlWords = ControlWords::$controlWords;

    try {
        ControlWords::$controlWords = [
            'first' => [
                'opcode' => 0x00,
                'modes' => [
                    Encoder::MODE_IMPLIED => [
                        'steps' => [
                            ControlWords::STEP_2 => 0x12345678,
                        ],
                    ],
                ],
            ],
            'second_bank' => [
                'opcode' => 0x01,
                'modes' => [
                    Encoder::MODE_IMMEDIATE => [
                        'steps' => [
                            ControlWords::STEP_1 => 0x0A0B0C0D,
                        ],
                    ],
                ],
            ],
        ];

        $generator = new ObjectGenerator($directory, 256, 32, false);
        withOutputBuffer(static fn (): string => $generator->generate());

        $rom0 = file_get_contents("{$directory}/rom_0_32.o");
        $rom2 = file_get_contents("{$directory}/rom_2_32.o");

        // Bank 0: step 2 at offset 2 -> 2 zero-filled 32-bit words followed by 0x12345678 LE
        expect($rom0)->toBe(
            pack('V', 0)
            .pack('V', 0)
            .pack('V', 0x12345678)
        );

        // Bank 2: (0x01 << 3) | (0x01 << 9) | 0x01 = 521 -> bank 2, offset 9
        expect($rom2)->toBe(str_repeat(pack('V', 0), 9).pack('V', 0x0A0B0C0D));
        expect(is_file("{$directory}/rom_0_32.hex"))->toBeTrue()
            ->and(is_file("{$directory}/rom_2_32.hex"))->toBeTrue()
            ->and(is_file("{$directory}/rom_1_32.o"))->toBeFalse();
    } finally {
        ControlWords::$controlWords = $originalControlWords;
        removeMicrocodeTempDirectory($directory);
    }
});

test('logs debug banner without altering binary output when debug is enabled', function (): void {
    $directory = createMicrocodeTempDirectory();
    $originalControlWords = ControlWords::$controlWords;

    try {
        ControlWords::$controlWords = [
            'sample' => [
                'opcode' => 0x00,
                'modes' => [
                    Encoder::MODE_IMPLIED => [
                        'steps' => [
                            ControlWords::STEP_2 => 0x1234ABCD,
                        ],
                    ],
                ],
            ],
        ];

        $log = '';

        withOutputBuffer(static function () use ($directory): void {
            $generator = new ObjectGenerator($directory, 256, 32, true);
            $generator->generate();
        }, $log);

        expect($log)->toContain("Debugging Microcode Generator.\n")
            ->and(file_get_contents("{$directory}/rom_0_32.o"))->toBe(
                pack('V', 0)
                .pack('V', 0)
                .pack('V', 0x1234ABCD)
            );
    } finally {
        ControlWords::$controlWords = $originalControlWords;
        removeMicrocodeTempDirectory($directory);
    }
});

test('writes little-endian low and high 16-bit binary ROM files with zero-filled gaps', function (): void {
    $directory = createMicrocodeTempDirectory();
    $originalControlWords = ControlWords::$controlWords;

    try {
        // Includes 0x0A in both high and low words to verify binary mode ('wb') on Windows.
        ControlWords::$controlWords = [
            'sample' => [
                'opcode' => 0x00,
                'modes' => [
                    Encoder::MODE_IMPLIED => [
                        'steps' => [
                            ControlWords::STEP_1 => 0x120A0ACD,
                        ],
                    ],
                ],
            ],
        ];

        $generator = new ObjectGenerator($directory, 256, 16, false);
        $log = '';

        withOutputBuffer(static fn (): string => $generator->generate(), $log);

        $lowFile = "{$directory}/rom_0_L.o";
        $highFile = "{$directory}/rom_0_H.o";
        $expectedLow = pack('v', 0).pack('v', 0x0ACD);
        $expectedHigh = pack('v', 0).pack('v', 0x120A);

        expect(file_get_contents($lowFile))->toBe($expectedLow)
            ->and(file_get_contents($highFile))->toBe($expectedHigh)
            ->and(file_get_contents("{$directory}/rom_0_L.hex"))
            ->toContain(bin2hex($expectedLow))
            ->toEndWith(":00000001FF\r\n")
            ->and(file_get_contents("{$directory}/rom_0_H.hex"))
            ->toContain(bin2hex($expectedHigh))
            ->toEndWith(":00000001FF\r\n")
            ->and($log)->toContain("File {$directory}/rom_0_L.hex created.\n")
            ->and($log)->toContain("File {$directory}/rom_0_H.hex created.\n");
    } finally {
        ControlWords::$controlWords = $originalControlWords;
        removeMicrocodeTempDirectory($directory);
    }
});

test('deletes old rom hex files when 15 or fewer exist', function (): void {
    $directory = createMicrocodeTempDirectory();
    $originalControlWords = ControlWords::$controlWords;

    try {
        $staleHex = "{$directory}/rom_stale.hex";
        $unrelatedHex = "{$directory}/other.hex";
        file_put_contents($staleHex, 'stale');
        file_put_contents($unrelatedHex, 'keep');

        ControlWords::$controlWords = [];

        $generator = new ObjectGenerator($directory, 256, 32, false);
        $log = '';

        withOutputBuffer(static fn (): string => $generator->generate(), $log);

        expect(is_file($staleHex))->toBeFalse()
            ->and(is_file($unrelatedHex))->toBeTrue()
            ->and($log)->toContain("Old .hex file {$staleHex} deleted.\n");
    } finally {
        ControlWords::$controlWords = $originalControlWords;
        removeMicrocodeTempDirectory($directory);
    }
});

test('skips deleting old rom hex files when more than 15 exist', function (): void {
    $directory = createMicrocodeTempDirectory();
    $originalControlWords = ControlWords::$controlWords;

    try {
        $staleFiles = [];
        for ($i = 0; $i < 16; $i++) {
            $path = "{$directory}/rom_stale_{$i}.hex";
            file_put_contents($path, 'stale');
            $staleFiles[] = $path;
        }

        ControlWords::$controlWords = [];

        $generator = new ObjectGenerator($directory, 256, 32, false);
        $log = '';

        withOutputBuffer(static fn (): string => $generator->generate(), $log);

        foreach ($staleFiles as $path) {
            expect(is_file($path))->toBeTrue();
        }

        expect($log)->not->toContain('deleted.');
    } finally {
        ControlWords::$controlWords = $originalControlWords;
        removeMicrocodeTempDirectory($directory);
    }
});
