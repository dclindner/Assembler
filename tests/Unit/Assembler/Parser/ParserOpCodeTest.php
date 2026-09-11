<?php

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\OpCode;

/** @var array<string,array<int,string>> OPCODE */
const OPCODE = [
    'load' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #32',
        AddressMode::RegisterIndirect->value => 'Dx, [Ix]',
        AddressMode::MemoryDirect->value => 'Bx, [0x9200]',
    ],
    'store' => [
        AddressMode::RegisterIndirect->value => '[Ix], Ax',
        AddressMode::MemoryDirect->value => '[0x9200], Ax',
    ]
];

/**
 *  @param array<string,array<int,string>> $map
 */
function execute(array $map): void
{
    foreach($map as $instruction => $operands) {
        $opCode = OpCode::fromMnemonic($instruction);

        if (is_null($opCode)) continue;

        foreach($operands as $mode => $operandString) {
            $config = new Config();
            $parser = new Parser($config);

            $result = $parser->parse(".code\n" . $instruction . ' ' . $operandString . "\n");

            expect($result->instructions)->toHaveCount(2, "Failure: {$instruction}");

            expect($result->instructions[1]->opcode->code)->toBe($opCode->code);
            expect($result->instructions[1]->opcode->mnemonic)->toBe($opCode->mnemonic);

            if (is_array($opCode->requiredOperands)) {
                expect(count($result->instructions[1]->operands))->toBeIn($opCode->requiredOperands);
            } else {
                expect($result->instructions[1]->operands)->toHaveCount($opCode->requiredOperands);
            }

            $operandIndex = 0;

            if (! in_array(AddressMode::NotApplicable, $opCode->dmode) || count($opCode->dmode) > 1) {
                expect($result->instructions[1]->operands[$operandIndex]->mode)->toBeIn($opCode->dmode, "Failure: {$instruction}");
                $operandIndex++;
            }

            if (! in_array(AddressMode::NotApplicable, $opCode->smode) || count($opCode->smode) > 1) {
                expect($result->instructions[1]->operands[$operandIndex]->mode)->toBeIn($opCode->smode, "Failure: {$instruction}");
            }
        }
    }
}

test('Can parse load/store instructions', function() {
    execute(OPCODE);
});

/** @var array<string,array<int,string>> JMP */
const JMP = [
    'jmp' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jeq' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jne' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jlt' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jge' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jgt' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jle' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jneg' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jpos' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jovf' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jno' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jc' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jnc' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jb' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jnb' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jz' => [
        AddressMode::Immediate->value => '0x0100',
    ],
    'jnz' => [
        AddressMode::Immediate->value => '0x0100',
    ],
];

test('Can parse jmp instructions', function() {
    execute(JMP);
});

/** @var array<string,array<int,string>> ALU */
const ALU = [
    'swap' => [
        AddressMode::Register->value => 'Ax, Bx',
    ],
    'add' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #32',
        AddressMode::RegisterIndirect->value => 'Dx, [Ix]',
        AddressMode::MemoryDirect->value => 'Bx, [0x9200]',
    ],
    'mul' => [
        AddressMode::Register->value => 'Cx, Ex',
    ],
    'div' => [
        AddressMode::Register->value => 'Cx, Ex',
    ],
    'adc' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #32',
        AddressMode::RegisterIndirect->value => 'Dx, [Ix]',
        AddressMode::MemoryDirect->value => 'Bx, [0x9200]',
    ],
    'sub' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #32',
        AddressMode::RegisterIndirect->value => 'Dx, [Ix]',
        AddressMode::MemoryDirect->value => 'Bx, [0x9200]',
    ],
    'sbb' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #32',
        AddressMode::RegisterIndirect->value => 'Dx, [Ix]',
        AddressMode::MemoryDirect->value => 'Bx, [0x9200]',
    ],
    'inc' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'dec' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'and' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'or' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'xor' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'not' => [
        AddressMode::Register->value => 'Cx',
    ],
    'rol' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'ror' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'shl' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'shr' => [
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'cmp' => [
        AddressMode::Register->value => 'Cx, Ex',
        AddressMode::Immediate->value => 'Ax, #2',
    ],
    'clc' => [
        AddressMode::Immediate->value => '',
    ],
    'stc' => [
        AddressMode::Immediate->value => '',
    ],
    'ldf' => [
        AddressMode::Register->value => 'Al',
    ],
    'stf' => [
        AddressMode::Immediate->value => '#0x01',
        AddressMode::Register->value => 'Ax',
    ],
];

const CONTROL = [
    'lcr' => [
        AddressMode::Register->value => 'Ax',
    ],
    'scr' => [
        AddressMode::Immediate->value => '#0x01',
        AddressMode::Register->value => 'Ax',
    ],
    'push' => [
        AddressMode::Immediate->value => '#0x01',
        AddressMode::Register->value => 'Ax',
    ],
    'pop' => [
        AddressMode::Register->value => 'Ax',
    ],
    'rti' => [
        AddressMode::Immediate->value => '',
    ],
    'jsr' => [
        AddressMode::Immediate->value => '#0x9200',
    ],
    'rsr' => [
        AddressMode::Immediate->value => '',
    ],
    'nop' => [
        AddressMode::Immediate->value => '',
    ],
    'halt' => [
        AddressMode::Immediate->value => '',
    ],
];

test('Can parse ALU-related instructions', function() {
    execute(ALU);
});

test('Can parse CONTROL-related instructions', function() {
    execute(CONTROL);
});

test('Will issue error when encountering invalid instruction', function() {
    
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse(".code\n" . "loadb Al, #0x0100" . "\n");

    $output = ob_get_clean();

    expect($result->errors)->toBe(1);
    expect($output)->toBe("ERROR: Line: 2: Unknown instruction found: loadb\n");
    expect($result->instructions)->toHaveCount(1);
});

test('Will issue error when encountering invalid register', function() {
    
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse(".code\n" . "load Ag, #0x0100" . "\n");

    $output = ob_get_clean();

    expect($result->errors)->toBe(2);
    expect($output)->toBe("ERROR: Line: 2: Invalid BYTEWORD register: Ag\nERROR: Line: 2: LOAD instruction destination operand must be a register.\n");
    expect($result->instructions)->toHaveCount(1);
});

test('Will issue error when encountering invalid source immediate operand', function() {
    
    $config = new Config();
    $parser = new Parser($config);

    ob_start();

    $result = $parser->parse(".code\n" . "load Ax, #0c0100" . "\n");

    $output = ob_get_clean();

    expect($result->errors)->toBe(3);
    expect($output)->toBe("ERROR: Line: 2: The label reference (0c0100) contains invalid characters.\nERROR: Line: 2: Invalid immediate operand: 0c0100\nERROR: Line: 2: LOAD instruction source operand must be a register, immediate value, indirect register, or memory reference.\n");
    expect($result->instructions)->toHaveCount(1);
});