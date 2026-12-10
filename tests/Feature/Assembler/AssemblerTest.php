<?php

declare(strict_types=1);

use App\Assembler\Engine\Assembler;
use App\Assembler\Types\Config;

test('Can assemble a single asm file.', function (): void {

    // Open the file and read its contents.
    $workingDirectory = base_path('tests/Files/fixtures/');
    $outputFilename = 'single.asm';
    $workingFilename = $workingDirectory.$outputFilename;
    $fileContents = file_get_contents($workingFilename);

    if (! $fileContents) {
        throw new Exception('Unable to locate text fixture.');
    }

    $config = new Config;
    $config->inputFile = $workingFilename;
    $config->outputFileName = $outputFilename;
    $config->workingDirectory = $workingDirectory;

    ob_start();

    $assembler = new Assembler($fileContents, $config);
    $assembler->assemble();

    ob_get_clean();

    expect($assembler->results->errors)->toBe(0);
    expect($assembler->results->instructions)->toHaveCount(63);
    expect($assembler->results->data)->toHaveCount(0);
    expect($assembler->results->directives)->toHaveCount(11);
    expect($assembler->results->imports)->toHaveCount(2);       // 0, 1

    // Label Base Validation
    expect($assembler->results->labels)->toHaveCount(3);        // global, local, reference
    expect($assembler->results->labels['global'][0])->toHaveCount(8);
    expect($assembler->results->labels['local'][1])->toHaveCount(15);
    expect($assembler->results->labels['reference'][1])->toHaveCount(12);
});

test('Can assemble an asm file with one import.', function (): void {

    // Open the file and read its contents.
    $workingDirectory = base_path('tests/Files/fixtures/');
    $outputFilename = 'oneImport.asm';
    $workingFilename = $workingDirectory.$outputFilename;
    $fileContents = file_get_contents($workingFilename);

    if (! $fileContents) {
        throw new Exception('Unable to locate text fixture.');
    }

    $config = new Config;
    $config->inputFile = $workingFilename;
    $config->outputFileName = $outputFilename;
    $config->workingDirectory = $workingDirectory;

    ob_start();

    $assembler = new Assembler($fileContents, $config);
    $assembler->assemble();

    ob_get_clean();

    expect($assembler->results->errors)->toBe(0);
    expect($assembler->results->instructions)->toHaveCount(72);
    expect($assembler->results->data)->toHaveCount(0);
    expect($assembler->results->directives)->toHaveCount(21);
    expect($assembler->results->imports)->toHaveCount(3);       // 0, 1

    // Label Base Validation
    expect($assembler->results->labels)->toHaveCount(3);        // global, local, reference
    expect($assembler->results->labels['global'][0])->toHaveCount(14);
    expect($assembler->results->labels['local'][1])->toHaveCount(21);
    expect($assembler->results->labels['reference'][1])->toHaveCount(12);
});

test('Can assemble an asm file with multiple imports.', function (): void {

    // Open the file and read its contents.
    $workingDirectory = base_path('tests/Files/fixtures/');
    $outputFilename = 'multipleImportAllOpCodes.asm';
    $workingFilename = $workingDirectory.$outputFilename;
    $fileContents = file_get_contents($workingFilename);

    if (! $fileContents) {
        throw new Exception('Unable to locate text fixture.');
    }

    $config = new Config;
    $config->inputFile = $workingFilename;
    $config->outputFileName = $outputFilename;
    $config->workingDirectory = $workingDirectory;

    ob_start();

    $assembler = new Assembler($fileContents, $config);
    $assembler->assemble();

    ob_get_clean();
    
    expect($assembler->results->errors)->toBe(0);

    expect($assembler->results->instructions)->toHaveCount(645);
    expect($assembler->results->data)->toHaveCount(7);
    expect($assembler->results->directives)->toHaveCount(39);
    expect($assembler->results->imports)->toHaveCount(9);       // 0, 1

    // Label Base Validation
    expect($assembler->results->labels)->toHaveCount(4);        // global, extern, local, reference
    expect($assembler->results->labels['global'][0])->toHaveCount(13);
    expect($assembler->results->labels['local'])->toHaveCount(8);
    expect($assembler->results->labels['local'][1])->toHaveCount(19);
    expect($assembler->results->labels['extern'])->toHaveCount(7);
    expect($assembler->results->labels['extern'][2])->toHaveCount(2);
    expect($assembler->results->labels['reference'])->toHaveCount(8);
    expect($assembler->results->labels['reference'][1])->toHaveCount(8);
});
