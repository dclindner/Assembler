<?php

declare(strict_types=1);

use App\Assembler\Engine\Encoder;

test("Can encode a 'jmp' instruction.", function (): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse('jmp #0x0200');

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(2);

    expect($encodedInstruction[0])->toBe(0x4000);
    expect($encodedInstruction[1])->toBe(0x0200);
});

test("Will not encode a 'jmp' instruction with invalid immediate operand.", function (): void {
    [$parser, $config] = setupParser();

    ob_start();

    $result = $parser->parse('jmp 0x0200');

    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 1: JMP instructions require an immediate value or reference to a resolvable label as the source operand.\n");
    expect($result->instructions)->toHaveCount(0);
});

test("Will not encode a 'jmp' instruction with an expression.", function (): void {
    [$parser, $config] = setupParser();

    ob_start();

    $result = $parser->parse('jmp (2+2)');

    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 1: JMP instructions require an immediate value or reference to a resolvable label as the source operand.\n");
    expect($result->instructions)->toHaveCount(0);
});

test('Can encode Register/Immediate instructions.', function (string $instruction, array $encoded): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(2);

    expect($encodedInstruction[0])->toBe($encoded[0]);
    expect($encodedInstruction[1])->toBe($encoded[1]);
})->with('opcodes-register-immediate');

test('Can encode Register/Register instructions.', function (string $instruction, array $encoded): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(1);

    expect($encodedInstruction[0])->toBe($encoded[0]);
})->with('opcodes-register-register');

test('Can encode Embedded Immediate instructions.', function (string $instruction, array $encoded): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(1);

    expect($encodedInstruction[0])->toBe($encoded[0]);
})->with('opcodes-register-embed-immediate');

test('Can encode Embedded Implied instructions.', function (string $instruction, array $encoded): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(1);

    expect($encodedInstruction[0])->toBe($encoded[0]);
})->with('opcodes-register-embed-implied');

test('Can encode NotApplicable/Immediate instructions.', function (string $instruction, array $encoded): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse($instruction);

    expect($result->instructions)->toHaveCount(1);

    $encoder = new Encoder($result, $config);

    $result = $encoder->encode();

    expect($result->instructions)->toHaveCount(1);

    $encodedInstruction = $result->instructions[0]->encoding;

    expect($encodedInstruction)->toHaveCount(2);

    expect($encodedInstruction[0])->toBe($encoded[0]);
    expect($encodedInstruction[1])->toBe($encoded[1]);
})->with('opcodes-notApplicable-Immediate');
