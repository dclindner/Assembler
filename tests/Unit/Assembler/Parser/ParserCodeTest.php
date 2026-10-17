<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;

test("Can parse '.code' directive with address", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.code 0x0100');

    dump(ob_get_clean());
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    if ($instruction->isDirective()) {
        expect($instruction->opcode)->toBe(Directive::CODE);
    }
    expect($instruction->operands)->toHaveCount(1);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
    expect($operand->value)->toBe(256);
});

test("Will parse '.code' directive without an address", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse('.code');

    expect($result->instructions)->toHaveLength(1);
    expect($result->instructions[0]->operands)->toHaveCount(0);
});

test("Will issue error when parsing '.code' directive with an invalid address", function (): void {
    $config = new Config;
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.code ox0100');

    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 1: Invalid address value for .code directive.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(1);
});
