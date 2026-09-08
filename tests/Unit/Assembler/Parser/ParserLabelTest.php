<?php

use App\Assembler\Engine\Parser;
use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;

test("Parser will create a local label", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('testlabel:');
    
    expect($result->instructions)->toHaveCount(1);
    expect($result->labels)->toHaveCount(1);
    expect($result->instructions[0]->type)->toBe(InstructionType::DIRECTIVE);
    expect($result->instructions[0]->opcode->mnemonic)->toBe('.label');
    expect($result->instructions[0]->operands[0]->isLabel())->toBeTrue();

    expect($result->labels['local'][1]['testlabel'])->toBeInstanceOf(Label::class);

    $label = $result->labels['local'][1]['testlabel'];

    expect($label->type)->toBe(LabelType::Local);
    expect($label->state)->toBe(LabelState::Unresolved);
});

test("Parser will not duplicate a local label", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse("testlabel:\ntestlabel:");
    
    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 2: Duplicate Local Label Found for label 'testlabel'.\n");
    
    expect($result->instructions)->toHaveCount(1);
    expect($result->labels)->toHaveCount(1);
    expect($result->errors)->toBe(1);
    expect($result->instructions[0]->type)->toBe(InstructionType::DIRECTIVE);
    expect($result->instructions[0]->opcode->mnemonic)->toBe('.label');
    expect($result->instructions[0]->operands[0]->isLabel())->toBeTrue();

    expect($result->labels['local'][1]['testlabel'])->toBeInstanceOf(Label::class);

    $label = $result->labels['local'][1]['testlabel'];

    expect($label->type)->toBe(LabelType::Local);
    expect($label->state)->toBe(LabelState::Unresolved);
});

test("Parser will create a global label", function() {
    $config = new Config();
    $parser = new Parser($config);

    $result = $parser->parse('testlabel::');

    expect($result->instructions)->toHaveCount(1);
    expect($result->labels)->toHaveCount(2);
    expect($result->instructions[0]->type)->toBe(InstructionType::DIRECTIVE);
    expect($result->instructions[0]->opcode->mnemonic)->toBe('.label');
    expect($result->instructions[0]->operands[0]->isLabel())->toBeTrue();

    expect($result->labels['global'][0]['testlabel'])->toBeInstanceOf(Label::class);
    expect($result->labels['local'][1]['testlabel'])->toBeInstanceOf(Label::class);

    $global = $result->labels['global'][0]['testlabel'];
    $local = $result->labels['local'][1]['testlabel'];

    expect($global->type)->toBe(LabelType::Global);
    expect($global->state)->toBe(LabelState::Unresolved);
    expect($local->type)->toBe(LabelType::Local);
    expect($local->state)->toBe(LabelState::Unresolved);
});

test("Parser will not duplicate a global label", function() {
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse("testlabel::\ntestlabel::");
    
    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 2: Duplicate Global Label Found for label 'testlabel'.\n");
    
    expect($result->instructions)->toHaveCount(1);
    expect($result->labels)->toHaveCount(2);
    expect($result->errors)->toBe(1);
    expect($result->instructions[0]->type)->toBe(InstructionType::DIRECTIVE);
    expect($result->instructions[0]->opcode->mnemonic)->toBe('.label');
    expect($result->instructions[0]->operands[0]->isLabel())->toBeTrue();

    expect($result->labels['global'][0]['testlabel'])->toBeInstanceOf(Label::class);
    expect($result->labels['local'][1]['testlabel'])->toBeInstanceOf(Label::class);

    $global = $result->labels['global'][0]['testlabel'];
    $local = $result->labels['local'][1]['testlabel'];

    expect($global->type)->toBe(LabelType::Global);
    expect($global->state)->toBe(LabelState::Unresolved);
    expect($local->type)->toBe(LabelType::Local);
    expect($local->state)->toBe(LabelState::Unresolved);
});