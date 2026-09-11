<?php

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\OperandType;

test("Can parse '.define' directive with hex value", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.define beginram = 0x9200');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    expect($instruction->opcode->mnemonic)->toBe(".define");
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Label);
    expect($operand->isLabel())->toBeTrue();

    if ($operand->isLabel()) {
        expect($operand->value->value)->toBe(37376);
    }

    expect($operand->mode)->toBe(AddressMode::NotApplicable);

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
    expect($operand->value)->toBe(37376);
});

test("Can parse '.define' directive with binary value", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.define beginram = 0b1010');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    expect($instruction->opcode->mnemonic)->toBe(".define");
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Label);
    expect($operand->isLabel())->toBeTrue();

    if ($operand->isLabel()) {
        expect($operand->value->value)->toBe(10);
        expect($operand->value->state)->toBe(LabelState::Resolved);
        expect($operand->value->type)->toBe(LabelType::Local);
    }
    
    expect($operand->mode)->toBe(AddressMode::NotApplicable);

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
    expect($operand->value)->toBe(10);
});

test("Can parse '.define' directive with octal value", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.define beginram = 0o7777');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    expect($instruction->opcode->mnemonic)->toBe(".define");
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Label);
    expect($operand->isLabel())->toBeTrue();

    if ($operand->isLabel()) {
        expect($operand->value->value)->toBe(4095);
        expect($operand->value->state)->toBe(LabelState::Resolved);
        expect($operand->value->type)->toBe(LabelType::Local);
    }
    
    expect($operand->mode)->toBe(AddressMode::NotApplicable);

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Number);
    expect($operand->isNumber())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
    expect($operand->value)->toBe(4095);
});

test("Can parse '.define' directive with resolvable expression", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.define beginram = (4+4/2)');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    expect($instruction->opcode->mnemonic)->toBe(".define");
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Label);
    expect($operand->isLabel())->toBeTrue();

    if ($operand->isLabel()) {
        expect($operand->value->value)->toBe(6);
        expect($operand->value->state)->toBe(LabelState::Resolved);
        expect($operand->value->type)->toBe(LabelType::Local);
    }
    
    expect($operand->mode)->toBe(AddressMode::NotApplicable);

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Expression);
    expect($operand->isExpression())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
});

test("Can parse '.define' directive with unresolvable expression", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('.define beginram = (ram_start+4/2)');
    
    expect($result->instructions)->toHaveCount(1);

    $instruction = $result->instructions[0];

    expect($instruction->type)->toBe(InstructionType::DIRECTIVE);
    expect($instruction->opcode->mnemonic)->toBe(".define");
    expect($instruction->operands)->toHaveCount(2);

    $operand = $instruction->operands[0];

    expect($operand->type)->toBe(OperandType::Label);
    expect($operand->isLabel())->toBeTrue();

    if ($operand->isLabel()) {
        expect($operand->value->value)->toBe(0);
        expect($operand->value->state)->toBe(LabelState::Unresolved);
        expect($operand->value->type)->toBe(LabelType::Local);
    }
    
    expect($operand->mode)->toBe(AddressMode::NotApplicable);

    $operand = $instruction->operands[1];

    expect($operand->type)->toBe(OperandType::Expression);
    expect($operand->isExpression())->toBeTrue();
    expect($operand->mode)->toBe(AddressMode::Immediate);
});

test("Will issue error when '.define' directive has an invalid value", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.define beginram = 0x123g');
    
    $output = ob_get_clean();
    
    expect($result->instructions)->toHaveCount(0);
    expect($output)->toBe("ERROR: Line: 1: The label reference (0x123g) contains invalid characters.\nERROR: Line: 1: The .define directive contains an invalid value definition.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(2);
});

test("Will issue error when '.define' directive has a character value", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse(".define beginram = 'a'");
    
    $output = ob_get_clean();

    expect($result->instructions)->toHaveCount(0);
    expect($output)->toBe("ERROR: Line: 1: The label reference ('a') contains invalid characters.\nERROR: Line: 1: The .define directive contains an invalid value definition.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(2);
});

test("Will issue error when '.define' directive has an invalid label", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.define 1234Dummy = 0x123');
    
    $output = ob_get_clean();
    
    expect($result->instructions)->toHaveCount(0);
    expect($output)->toBe("ERROR: Line: 1: The label (1234Dummy) contains invalid characters.\nERROR: Line: 1: The .define directive contains an invalid label.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(2);
});

test("Will issue error when '.define' directive has an invalid assignment", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.define dummy + 0x123');
    
    $output = ob_get_clean();

    expect($result->instructions)->toHaveCount(0);
    expect($output)->toBe("ERROR: Line: 1: The .define directive is not a valid assignment.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(1);
});

test("Will issue error with an empty '.define' directive", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse('.define');
    
    $output = ob_get_clean();

    expect($result->instructions)->toHaveCount(0);
    expect($output)->toBe("ERROR: Line: 1: The .define directive requires a formatted assigment statement.\n");
    expect($result->instructions)->toHaveLength(0);
    expect($result->errors)->toEqual(1);
});