<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;

test('Parser will ignore whitespace', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse("\n\n\t      \n.origin 0x0100");

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);
});

test('Parser will ignore inline comments', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse('.origin 0x0100  // Testing Inline Comments');

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);
});

test("Parser will ignore single line '//' comments", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse("// This is a test\n.origin 0x0100");

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);
});

test("Parser will ignore single line ';' comments", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse("; This is a test\n; This is another test\n\t.origin 0x0100");

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);
});

test('Parser will ignore multiline comments', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse("/* This is a test\n * testing some more!\n */\n.origin 0x0100");

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);
});

test('Parser will error on unclosed multiline comments', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse("/* This is a test\n * testing some more!\n \n.origin 0x0100");

    expect($result->instructions)->toHaveCount(0);
});
