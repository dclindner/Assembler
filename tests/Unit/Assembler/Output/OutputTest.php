<?php

declare(strict_types=1);

use App\Assembler\Engine\Output;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OpCode;

test('writes instruction and data output, with or without debug logging', function (bool $debug): void {
    $directory = sys_get_temp_dir()
        .DIRECTORY_SEPARATOR
        .'assembler-output-'.bin2hex(random_bytes(8));

    if (! mkdir($directory)) {
        throw new RuntimeException("Unable to create test directory: {$directory}");
    }

    $binaryFile = $directory.DIRECTORY_SEPARATOR.'result_16.bin';
    $hexFile = $directory.DIRECTORY_SEPARATOR.'result_16.hex';
    $bufferLevel = ob_get_level();

    try {
        $config = new Config;
        $config->debug = $debug;
        $config->outputFileName = 'result';
        $config->workingDirectory = $directory;

        $instruction = new Instruction(
            new OpCode('nop'),
            InstructionType::INSTRUCTION,
            address: 4
        );
        $instruction->encoding = [0x1234, 0xABCD];

        $data = new Instruction(
            Directive::DATA,
            InstructionType::DATA,
            address: 10
        );
        $data->encoding = [0x34, 0x12, 0xCD, 0xAB];

        $results = new AssemblerResults;
        $results->instructions = [$instruction];
        $results->data = [$data];

        ob_start();
        $returnedResults = new Output($results, $config)->output();
        $debugLog = ob_get_clean();

        $expectedBinary = "\x00\x00\x00\x00"
            ."\x34\x12\xCD\xAB"
            ."\x00\x00"
            ."\x34\x12\xCD\xAB";

        expect($returnedResults)->toBe($results)
            ->and($results->state)->toBe('Outputting')
            ->and($results->hexout)->toBe([
                4 => 0x1234,
                6 => 0xABCD,
                10 => 0x1234,
                12 => 0xABCD,
            ])
            ->and(file_get_contents($binaryFile))->toBe($expectedBinary)
            ->and(file_get_contents($hexFile))
            ->toContain(bin2hex($expectedBinary))
            ->toContain(":00000001FF\r\n");

        if ($debug) {
            expect($debugLog)->toContain('DEBUG: Output:');
        } else {
            expect($debugLog)->toBe('');
        }
    } finally {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }

        foreach ([$binaryFile, $hexFile] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        rmdir($directory);
    }
})->with([false, true]);
