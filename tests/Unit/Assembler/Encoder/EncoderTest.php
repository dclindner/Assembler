<?php

declare(strict_types=1);

use App\Assembler\Engine\Encoder;
use App\Assembler\Engine\Parser;
use App\Assembler\Types\Config;

test("Can encode a 'jmp' instruction.", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse('jmp 0x0200');

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(2);

    expect($encodedInstruction[0])->toBe(0x4000);
    expect($encodedInstruction[1])->toBe(0x0200);
});

test('Can encode an Immediate instruction.', function (string $instruction): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    // expect($encodedInstruction)->toHaveCount(2);

    // expect($encodedInstruction[0])->toBe(0x4000);
    // expect($encodedInstruction[1])->toBe(0x0200);

})->with('opcodes');
