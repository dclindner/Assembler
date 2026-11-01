<?php

declare(strict_types=1);

namespace App\Assembler\Types;

/**
 * ALU
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 *
 * @phpstan-type AluOpDef    array{
 *  name: string,
 *  code: int,
 *  bin: string
 * }
 */
final class Alu
{
    /** @var AluOpDef[] */
    public const array CODES = [
        [
            'name' => 'add',
            'code' => 0,
            'bin' => '00000',
        ],
        [
            'name' => 'inc a',
            'code' => 1,
            'bin' => '00001',
        ],
        [
            'name' => 'sub',
            'code' => 2,
            'bin' => '00010',
        ],
        [
            'name' => 'dec a',
            'code' => 3,
            'bin' => '00011',
        ],
        [
            'name' => 'xor',
            'code' => 4,
            'bin' => '00100',
        ],
        [
            'name' => 'inv a',
            'code' => 5,
            'bin' => '00101',
        ],
        [
            'name' => 'or',
            'code' => 6,
            'bin' => '00110',
        ],
        [
            'name' => 'and',
            'code' => 7,
            'bin' => '00111',
        ],
        [
            'name' => 'lsr a',
            'code' => 8,
            'bin' => '01000',
        ],
        [
            'name' => 'lsl a',
            'code' => 9,
            'bin' => '01001',
        ],
        [
            'name' => 'ror a',
            'code' => 10,
            'bin' => '01010',
        ],
        [
            'name' => 'rol a',
            'code' => 11,
            'bin' => '01011',
        ],
        [
            'name' => 'inc 2',
            'code' => 12,
            'bin' => '01100',
        ],
        [
            'name' => 'adc',
            'code' => 13,
            'bin' => '01101',
        ],
        [
            'name' => 'sbb',
            'code' => 14,
            'bin' => '01110',
        ],
        [
            'name' => 'dec 2',
            'code' => 15,
            'bin' => '01111',
        ],
        [
            'name' => 'clc',
            'code' => 16,
            'bin' => '10000',
        ],
        [
            'name' => 'stc',
            'code' => 17,
            'bin' => '10001',
        ],
        [
            'name' => 'mult',
            'code' => 18,
            'bin' => '10010',
        ],
        [
            'name' => 'multh',
            'code' => 19,
            'bin' => '10011',
        ],
        [
            'name' => 'div',
            'code' => 20,
            'bin' => '10100',
        ],
        [
            'name' => 'divr',
            'code' => 21,
            'bin' => '10101',
        ],
    ];
}
