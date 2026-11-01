<?php

declare(strict_types=1);

namespace App\Documentor\Engine;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;

use App\Assembler\Engine\Encoder;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Alu;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\RegisterType;
use App\Microcode\Types\ControlWords;
use DateTimeImmutable;

use function file_put_contents;
use function json_encode;

/**
 * Builder Class
 *
 * This creates essential documentation for DCPU custom processor
 * It includes:
 * - Register definitions
 * - ALU Operations
 * - Instruction Encoding:
 *      - Instruction OpCode
 *      - Address Modes
 *      - SMODE/DMODE
 *      - Number of Steps Required for each address Mode
 *      - Microcode Base Address
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 *
 * @phpstan-import-type opCodeItem from OpCode
 *
 * @phpstan-type MetaDef array{
 *  version: string,
 *  date: string,
 * }
 * @phpstan-type RegisterDef array{
 *  name: string,
 *  code: int,
 *  group: string
 * }
 * @phpstan-type AluOpDef    array{
 *  name: string,
 *  code: int,
 *  bin: string
 * }
 * @phpstan-type MicrocodeDef array{
 *  cycles: int|string,
 *  address: int,
 *  firstStep: int
 * }
 * @phpstan-type OperandsDef array{
 *  dmode: string[],
 *  smode: string[],
 *  dcode?: int,
 *  scode?: int,
 *  embed?: bool,
 *  required?: int|int[]
 * }
 * @phpstan-type InstructionDef array{
 *     mnemonic: string,
 *     code: int,
 *     addressModes: array<string,MicrocodeDef>,
 *     operands: OperandsDef,
 * }
 */
final class Builder
{
    /**
     * @var array{
     *  meta: MetaDef,
     *  registers: RegisterDef[],
     *  aluOps: AluOpDef[],
     *  instructions: InstructionDef[]
     * } $definition
     */
    public array $definition;

    public function __construct()
    {
        $date = new DateTimeImmutable;

        $this->definition = [
            'meta' => [
                'version' => '0.1.0',
                'date' => $date->format('Y-m-d H:i:s'),
            ],
            'registers' => [],
            'aluOps' => [],
            'instructions' => [
                [
                    'mnemonic' => 'fetch',
                    'code' => 0,
                    'addressModes' => [
                        'all' => [
                            'address' => 0,
                            'cycles' => 2,
                            'firstStep' => 0,
                        ],
                    ],
                    'operands' => [
                        'dmode' => [
                            'NotApplicable',
                        ],
                        'smode' => [
                            'NotApplicable',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function build(): void
    {
        $this->buildRegisterList();

        $this->buildAluList();

        $this->buildInstructionList();

        $json = json_encode($this->definition, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        file_put_contents('./docs/outline.json', $json);
    }

    private function buildRegisterList(): void
    {
        $registers = RegisterType::cases();

        foreach ($registers as $register) {
            $this->definition['registers'][] = [
                'name' => $register->value,
                'code' => $register->id(),
                'group' => $register->getRegisterGroupType()->name,
            ];
        }
    }

    private function buildAluList(): void
    {
        $aluCodes = Alu::CODES;

        foreach ($aluCodes as $aluCode) {
            $this->definition['aluOps'][] = $aluCode;
        }
    }

    private function buildInstructionList(): void
    {
        $mappings = OpCode::$mapping;

        foreach ($mappings as $name => $mapping) {
            $row = [
                'mnemonic' => $name,
                'code' => $mapping['code'],
                'operands' => [
                    'dmode' => array_map(fn (AddressMode $type): string => $type->name, $mapping['dmode']),
                    'smode' => array_map(fn (AddressMode $type): string => $type->name, $mapping['smode']),
                ],
            ];

            if (array_key_exists('dcode', $mapping)) {
                $row['dcode'] = $mapping['dcode'];
            }

            if (array_key_exists('scode', $mapping)) {
                $row['scode'] = $mapping['scode'];
            }

            if (array_key_exists('embed', $mapping)) {
                $row['embed'] = $mapping['embed'];
            }

            $modes = $this->addMicroCodeModes($mapping, $name);

            $row['addressModes'] = $modes;

            $this->definition['instructions'][] = $row;
        }
    }

    /**
     * Add Micro Code Modes
     *
     * @param  opCodeItem  $mapping
     * @return array<string,MicrocodeDef>
     */
    private function addMicroCodeModes(array $mapping, string $name): array
    {
        $modes = [];

        foreach ($mapping['modes'] as $mode) {
            $cycleCount = 0;
            $firstStep = 2;

            if (! array_key_exists($name, ControlWords::$controlWords)) {
                if ($mapping['code'] < 8) {
                    $modes['Immediate'] = [
                        'cycles' => 4,
                        'firstStep' => 2,
                        'address' => $this->calculateBaseAddress($mapping['code'], 1, 2),
                    ];
                }

                break;
            }

            $use_modeName = $mode->name;
            $use_modeValue = $mode->value;

            if (! array_key_exists($use_modeValue, ControlWords::$controlWords[$name]['modes'])) {
                if ($mode === AddressMode::NotApplicable) {
                    $use_modeName = 'Implied';
                    $use_modeValue = Encoder::MODE_IMPLIED;

                    $cycleCount = count(ControlWords::$controlWords[$name]['modes'][$use_modeValue]['steps']);

                    if (array_key_exists(0, ControlWords::$controlWords[$name]['modes'][$use_modeValue]['steps'])) {
                        $firstStep = 0;
                    } else {
                        $cycleCount += 2;
                    }

                    $modes[$use_modeName] = [
                        'cycles' => $cycleCount,
                        'firstStep' => $firstStep,
                        'address' => $this->calculateBaseAddress($mapping['code'], $use_modeValue, 2),
                    ];

                } else {
                    $modes[$use_modeName] = [
                        'cycles' => 'Not Implemented',
                        'firstStep' => 2,
                        'address' => $this->calculateBaseAddress($mapping['code'], $use_modeValue, 2),
                    ];
                }

                continue;
            }

            $cycleCount = count(ControlWords::$controlWords[$name]['modes'][$use_modeValue]['steps']);

            if (array_key_exists(0, ControlWords::$controlWords[$name]['modes'][$use_modeValue]['steps'])) {
                $firstStep = 0;
            } else {
                $cycleCount += 2;
            }

            $modes[$mode->name] = [
                'cycles' => $cycleCount,
                'firstStep' => $firstStep,
                'address' => $this->calculateBaseAddress($mapping['code'], $use_modeValue, $firstStep),
            ];

        }

        return $modes;
    }

    private function calculateBaseAddress(int $opcode, int $mode, int $step = 0): int
    {
        return $mode << 9 | $opcode << 3 | $step;
    }
}
