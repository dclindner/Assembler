<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\OperandType;

test('Can instantiate the Parser', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    expect($parser)->toBeInstanceOf(Parser::class);
});

test("Can parse '.origin' directive with starting address", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse('.origin 0x0400');

    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective());
    expect($instruction->opcode)->toBe(Directive::ORIGIN);
    expect($instruction->operands)->toHaveCount(1);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
});

test("Will issue error when parsing '.origin' directive without starting address", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.origin');

    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 1: The .origin directive requires one operand.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(1);
});
