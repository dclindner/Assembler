<?php

namespace App\Documentor\Engine;

use App\Assembler\Types\OpCode;
use App\Assembler\Types\RegisterType;
use App\Microcode\Types\ControlWords;

/**
 * This should create essential documentation for DCPU custom processor
 * It should include:
 * - Register definitions
 * - ALU Operations
 * - Instruction Encoding:
 *      - Instruction OpCode
 *      - Address Modes
 *      - SREG/DREG
 *      - Number of Steps Required for each address Mode
 *      - Microcode Base Address
 */

/**
 * Builder Class
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 * 
 * @phpstan-type RegisterDef array{
 *  name: string, 
 *  code: int, 
 * }
 * @phpstan-type AluOpDef    array{
 *  name: string, 
 *  code: int
 * }
 * @phpstan-type MicrocodeDef array{
 *  cycles: int, 
 *  address: int,
 *  firstStep: int
 * }
 * @phpstan-type OperandsDef array{
 *  dreg: string[], 
 *  sreg: string[], 
 *  dcode?: int, 
 *  scode?: int, 
 *  embed?: bool, 
 *  required?: int|int[]
 * }
 * 
 * @phpstan-type InstructionDef array{
 *     name: string,
 *     code: int,
 *     addressModes: array<string,MicrocodeDef>,
 *     operands: OperandsDef,
 *     handler?: string,
 * }
 */
class Builder
{
    /**
     * @var array{
     *  registers: RegisterDef[],
     *  aluOps: AluOpDef[],
     *  instructions: InstructionDef[]
     * } $definition
     */
    public array $definition;

    public function __construct()
    {
        $this->definition = [
            'registers' => [],
            'aluOps' => [],
            'instructions' => []
        ];
    }

    public function build(): void
    {
        $mappings = OpCode::$mapping;
        $registers = RegisterType::cases();

        foreach($registers as $register) {
            $this->definition['registers'][] = ['name' => $register->value, 'code' => $register->id()];
        }

        foreach($mappings as $name => $mapping) {
             $row = [
                'name' => $name,
                'code' => $mapping['code'],
                'operands' => [
                    'dreg' => array_map(fn($type):string => $type->name, $mapping['dreg']),
                    'sreg' => array_map(fn($type):string => $type->name, $mapping['sreg']),
                ],
                'handler' => $mapping['handler'] ?? "Undefined"
            ];

            $modes = [];

            foreach($mapping['modes'] as $mode) {
                $cycleCount = 0;
                $firstStep = 0;

                if (!array_key_exists($name, ControlWords::$controlWords)) {
                    if ($mapping['code'] < 8) {
                        $cycleCount = 4;

                        $modes['Immediate'] = [
                            'cycles' => $cycleCount,
                            'address' => $this->calculateBaseAddress($mapping['code'], 1, 2),
                            'firstStep' => 2,
                        ];
                    }
                    break;
                }

                if (!array_key_exists($mode->value, ControlWords::$controlWords[$name]['modes'])) {
                    $modes[$mode->name] = [
                        'cycles' => 0,
                        'firstStep' => 2,
                        'address' => $this->calculateBaseAddress($mapping['code'], $mode->value, 2),
                    ];
                    continue;
                }

                $cycleCount = count(ControlWords::$controlWords[$name]['modes'][$mode->value]['steps']);

                if (!array_key_exists(0, ControlWords::$controlWords[$name]['modes'][$mode->value]['steps'])) {
                    $cycleCount += 2;
                    $firstStep = 2;
                }

                $modes[$mode->name] = [
                    'cycles' => $cycleCount,
                    'address' => $this->calculateBaseAddress($mapping['code'], $mode->value, $firstStep),
                    'firstStep' => $firstStep
                ];
            }

            $row['addressModes'] = $modes;
            
            if (array_key_exists('dcode', $mapping)) {
                $row['dcode'] = $mapping['dcode'];
            }
            
            if (array_key_exists('scode', $mapping)) {
                $row['scode'] = $mapping['scode'];
            }
            
            if (array_key_exists('embed', $mapping)) {
                $row['embed'] = $mapping['embed'];
            }

            $this->definition['instructions'][] = $row;
        }

        dump($this->definition);
    }

    private function calculateBaseAddress(int $opcode, int $mode, int $step = 0): int
    {
        return $mode << 9 | $opcode << 3 | $step;
    }
}
