<?php

declare(strict_types=1);

use Tests\Helpers\CpuEmulator;

function boot(): CpuEmulator
{
    $emu = new CpuEmulator();
    $emu->loadBinaryFile(base_path('tests/Files/asm/Validation/cputests_16.bin'));

    return $emu;
}

test('It passes the instruction validation tests', function (): void {
    $emu = boot();
    $emu->boot();

    $outputMessage = sprintf('0x%04X', $emu->readRegister(12));

    // Ix Register should hold 0x1111 - Indicating Test Success.
    expect($emu->readRegister(12))
        ->toBe(0x1111, "Failed Validation Test: at PC: {$outputMessage}");
});
