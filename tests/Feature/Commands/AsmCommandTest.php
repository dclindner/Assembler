<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

afterEach(function (): void {
    $filesToDelete = glob('./tests/Files/fixtures/*.{lst,bin,hex,src}', GLOB_BRACE) ?: [];

    array_map(unlink(...), array_filter($filesToDelete, is_file(...)));
});

test('it can assemble a file', function (): void {
    /** @var TestCase $this */
    $command = $this->artisan('asm ./tests/Files/fixtures/single.asm');

    assert($command instanceof PendingCommand);

    $command
        ->expectsOutput('Assembly completed.')
        ->assertExitCode(Command::SUCCESS)
        ->run();
});

test('it can assemble a file and create the output files', function (): void {
    /** @var TestCase $this */
    $command = $this->artisan('asm ./tests/Files/fixtures/single.asm -O');

    assert($command instanceof PendingCommand);

    $command
        ->expectsOutput('Assembly completed.')
        ->assertExitCode(Command::SUCCESS)
        ->run();

    expect(is_file('./tests/Files/fixtures/single.src'))->toBeFalse()
        ->and(is_file('./tests/Files/fixtures/single_16.hex'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single_16.bin'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single.lst'))->toBeFalse();
});

test('it can assemble a file and create the print file', function (): void {
    /** @var TestCase $this */
    $command = $this->artisan('asm ./tests/Files/fixtures/single.asm -P');

    assert($command instanceof PendingCommand);

    $command
        ->expectsOutput('Assembly completed.')
        ->assertExitCode(Command::SUCCESS)
        ->run();

    expect(is_file('./tests/Files/fixtures/single.src'))->toBeFalse()
        ->and(is_file('./tests/Files/fixtures/single.lst'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single_16.hex'))->toBeFalse()
        ->and(is_file('./tests/Files/fixtures/single_16.bin'))->toBeFalse();
});

test('it can assemble a file and create the source file', function (): void {
    /** @var TestCase $this */
    $command = $this->artisan('asm ./tests/Files/fixtures/single.asm -S');

    assert($command instanceof PendingCommand);

    $command
        ->expectsOutput('Assembly completed.')
        ->assertExitCode(Command::SUCCESS)
        ->run();

    expect(is_file('./tests/Files/fixtures/single.src'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single.lst'))->toBeFalse()
        ->and(is_file('./tests/Files/fixtures/single_16.hex'))->toBeFalse()
        ->and(is_file('./tests/Files/fixtures/single_16.bin'))->toBeFalse();
});

test('it can assemble a file and create all supporting files', function (): void {
    /** @var TestCase $this */
    $command = $this->artisan('asm ./tests/Files/fixtures/single.asm -O -P -S');

    assert($command instanceof PendingCommand);

    $command
        // ->expectsOutput('Output file generation completed.')
        ->expectsOutput('Assembly completed.')
        ->assertExitCode(Command::SUCCESS)
        ->run();

    expect(is_file('./tests/Files/fixtures/single.src'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single.lst'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single_16.hex'))->toBeTrue()
        ->and(is_file('./tests/Files/fixtures/single_16.bin'))->toBeTrue();
});
