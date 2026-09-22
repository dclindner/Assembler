<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\OperandType;

test("Can parse .rodata directive with starting address", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.rodata 0x9200');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);

    if ($instruction->isDirective()) {
        expect($instruction->opcode)->toBe(Directive::RODATA);
    }
    expect($instruction->operands)->toHaveCount(1);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->value)->toBe(37376);
});

test("Can parse .rodata directive without starting address (auto)", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.rodata');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    if ($instruction->isDirective()) {
        expect($instruction->opcode)->toBe(Directive::RODATA);
    }
    expect($instruction->operands)->toHaveCount(0);
});

test("Can parse .data directive with string value", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse(".rodata 0x0100\nprompt		DS	\"> \", 0x00\n");
    
    expect($result->instructions)->toHaveCount(1);
    expect($result->data)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    if ($instruction->isDirective()) {
        expect($instruction->opcode)->toBe(Directive::RODATA);
    }
    expect($instruction->operands)->toHaveCount(1);

    $operand = $instruction->operands[0];

    expect($operand->isNumber())->toBeTrue();
    expect($operand->value)->toBe(256);

    $instruction = $result->data[0];

    expect($instruction->type)->toBe(InstructionType::DATA);
    if ($instruction->isData()) {
        expect($instruction->opcode)->toBe(Directive::DATA);
    }
    expect($instruction->operands)->toHaveCount(4);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::DataLabel);
    expect($operand->isDataLabel())->toBeTrue();

    if ($operand->isDataLabel()) {
        expect($operand->value->value)->toBe(0);
        expect($operand->value->state)->toBe(LabelState::Unresolved);
        expect($operand->value->type)->toBe(LabelType::Local);
        expect($operand->mode)->toBe(AddressMode::NotApplicable);
    }

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::DataString);
    expect($operand->isDataString())->toBeTrue();

    if ($operand->isDataString()) {
        expect($operand->value)->toBe('> ');
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[2];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[3];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }
});

test("Can parse .data directive with expression", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse(".rodata 0x0100\ntestData	DW	(7 + 0x4123)\n");
    
    expect($result->instructions)->toHaveCount(2);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    if ($instruction->isDirective()) {
        expect($instruction->opcode)->toBe(Directive::RODATA);
    }
    expect($instruction->operands)->toHaveCount(1);

    $instruction = $result->instructions[1];

    expect($instruction->type)->toBe(InstructionType::DATA);
    if ($instruction->isData()) {
        expect($instruction->opcode)->toBe(Directive::DATA);
    }
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::DataLabel);
    expect($operand->isDataLabel())->toBeTrue();

    if ($operand->isDataLabel()) {
        expect($operand->value->value)->toBe(0);
        expect($operand->value->state)->toBe(LabelState::Unresolved);
        expect($operand->value->type)->toBe(LabelType::Local);
        expect($operand->mode)->toBe(AddressMode::NotApplicable);
    }

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Expression);
    expect($operand->isExpression())->toBeTrue();

    if ($operand->isExpression()) {
        expect($operand->value->value)->toBe(16682);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }
});

test("Can parse multiple .data directives", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse(".rodata 0x0100\nprompt		DS	\"> \", 0x00\nkbdOVFMsg	DS	\"Kbd Buffer Full...\", 0x0a, 0x00\n");
    
    expect($result->instructions)->toHaveCount(3);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::RODATA);
    expect($instruction->operands)->toHaveCount(1);

    $instruction = $result->instructions[1];

    expect($instruction->isData())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::DATA);
    expect($instruction->operands)->toHaveCount(4);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::DataLabel);
    expect($operand->isDataLabel())->toBeTrue();

    if ($operand->isDataLabel()) {
        expect($operand->value->value)->toBe(0);
        expect($operand->value->state)->toBe(LabelState::Unresolved);
        expect($operand->value->type)->toBe(LabelType::Local);
        expect($operand->mode)->toBe(AddressMode::NotApplicable);
    }

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::DataString);
    expect($operand->isDataString())->toBeTrue();

    if ($operand->isDataString()) {
        expect($operand->value)->toBe('> ');
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[2];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[3];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $instruction = $result->instructions[2];

    expect($instruction->isData())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::DATA);
    expect($instruction->operands)->toHaveCount(4);
});

test("Will issue error if orphaned .data declaration encountered", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse(".rodata 0x0100\nprompt		DS	\"> \", 0x00\n.end\nkbdOVFMsg	DS	\"Kbd Buffer Full...\", 0x0a, 0x00\n");
    
    $output = ob_get_clean();

    expect($result->instructions)->toHaveCount(3);

    $instruction = $result->instructions[0];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::RODATA);
    expect($instruction->operands)->toHaveCount(1);

    $instruction = $result->instructions[1];

    expect($instruction->isData());
    expect($instruction->opcode)->toBe(Directive::DATA);
    expect($instruction->operands)->toHaveCount(4);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::DataLabel);
    expect($operand->isDataLabel())->toBeTrue();

    if ($operand->isDataLabel()) {
        expect($operand->value->value)->toBe(0);
        expect($operand->value->state)->toBe(LabelState::Unresolved);
        expect($operand->value->type)->toBe(LabelType::Local);
        expect($operand->mode)->toBe(AddressMode::NotApplicable);
    }

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::DataString);
    expect($operand->isDataString())->toBeTrue();

    if ($operand->isDataString()) {
        expect($operand->value)->toBe('> ');
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[2];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $operand = $instruction->operands[3];

    expect($operand->type)->toBe(OperandType::DataByte);
    expect($operand->isDataByte())->toBeTrue();

    if ($operand->isDataByte()) {
        expect($operand->value)->toBe(0);
        expect($operand->mode)->toBe(AddressMode::Immediate);
    }

    $instruction = $result->instructions[2];

    expect($instruction->isDirective())->toBeTrue();
    expect($instruction->opcode)->toBe(Directive::END);
    expect($instruction->operands)->toHaveCount(0);

    expect($output)->toBe("ERROR: Line: 4: Unknown instruction found: kbdOVFMsg\n");
    expect($result->errors)->toBe(1);
});