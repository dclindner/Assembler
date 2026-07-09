<?php

namespace App\Microcode\Types;

use App\Assembler\Engine\Encoder;
use App\Assembler\Types\OpCode;

class ControlWords
{
    // JMP Decisions - Uses the Mode bits of Instruction.
    public const NO_JUMP = 0b00;        // No Jump - Condition not met.
    public const JUMP = 0b01;           // Jump - Condition Met

    // The negative condition of a JMP (i.e. JEQ and its negative analogue JNE)
    public const NO_NOT_JUMP = 0b10;    // No Jump
    public const NOT_JUMP = 0b11;       // Jump

    // STEP STAGES
    public const STEP_FIELD = 0b111;
    public const STEP_0     = 0b000;
    public const STEP_1     = 0b001;
    public const STEP_2     = 0b010;
    public const STEP_3     = 0b011;
    public const STEP_4     = 0b100;
    public const STEP_5     = 0b101;
    public const STEP_6     = 0b110;
    public const STEP_7     = 0b111;

    // Control Word Assignments
    public const OUTPUT_ALU_STAT        = 0b00000000000000000000000000000001;
    public const OUTPUT_ALU             = 0b00000000000000000000000000000010;
    public const OUTPUT_PC              = 0b00000000000000000000000000000100;
    public const OUTPUT_MEMORY          = 0b00000000000000000000000000001000;
    public const INDEX_OP               = 0b00000000000000000000000000010000;
    public const OUTPUT_REGISTER        = 0b00000000000000000000000000100000;
    public const ALU_OPCODE_3           = 0b00000000000000000000000001000000;
    public const ALU_OPCODE_2           = 0b00000000000000000000000010000000;
    public const ALU_OPCODE_1           = 0b00000000000000000000000100000000;
    public const ALU_OPCODE_0           = 0b00000000000000000000001000000000;
    public const ALU_SIGNED             = 0b00000000000000000000010000000000;   // NOT Implemented
    public const PC_COUNT               = 0b00000000000000000000100000000000;
    public const NOT_USED               = 0b00000000000000000001000000000000;   // Have not used.
    public const STEP_CLEAR             = 0b00000000000000000010000000000000;
    public const STORE_PC               = 0b00000000000000000100000000000000;
    public const STORE_INSTRUCTION      = 0b00000000000000001000000000000000;
    public const STORE_ADDRESS          = 0b00000000000000010000000000000000;
    public const STORE_MEMORY           = 0b00000000000000100000000000000000;
    public const STORE_REGISTER         = 0b00000000000001000000000000000000;
    public const REGISTER_SWITCH        = 0b00000000000010000000000000000000;
    public const STORE_TDR              = 0b00000000000100000000000000000000;
    public const OUTPUT_TDR             = 0b00000000001000000000000000000000;
    public const NOT_USED2              = 0b00000000010000000000000000000000;   // NOT USED
    public const FLAGS_BUS_IN           = 0b00000000100000000000000000000000;
    public const HALT                   = 0b00000001000000000000000000000000;
    public const INT_OUT                = 0b00000010000000000000000000000000;
    public const CTRL_OUT               = 0b00000100000000000000000000000000;
    public const BW                     = 0b00001000000000000000000000000000;
    public const USE_TD                 = 0b00010000000000000000000000000000;
    public const ALU_OPCODE_4           = 0b00100000000000000000000000000000;
    public const STORE_CTRL             = 0b01000000000000000000000000000000;


    // ALU OpCodes
    public const ALU_ADD = 0b00000;
    public const ALU_INCA = self::ALU_OPCODE_0;
    public const ALU_SUB = self::ALU_OPCODE_1;
    public const ALU_DECA = self::ALU_OPCODE_0 | self::ALU_OPCODE_1;
    public const ALU_XOR = self::ALU_OPCODE_2;
    public const ALU_INVA = self::ALU_OPCODE_0 | self::ALU_OPCODE_2;
    public const ALU_OR = self::ALU_OPCODE_1 | self::ALU_OPCODE_2;
    public const ALU_AND = self::ALU_OPCODE_0 | self::ALU_OPCODE_1 | self::ALU_OPCODE_2;
    public const ALU_LSR = self::ALU_OPCODE_3;
    public const ALU_LSL = self::ALU_OPCODE_0 | self::ALU_OPCODE_3;
    public const ALU_ROR = self::ALU_OPCODE_1 | self::ALU_OPCODE_3;
    public const ALU_ROL = self::ALU_OPCODE_0 | self::ALU_OPCODE_1 | self::ALU_OPCODE_3;
    public const ALU_INC2 = self::ALU_OPCODE_2 | self::ALU_OPCODE_3;
    public const ALU_ADC = self::ALU_OPCODE_0 | self::ALU_OPCODE_2 | self::ALU_OPCODE_3;
    public const ALU_SBB = self::ALU_OPCODE_1 | self::ALU_OPCODE_2 | self::ALU_OPCODE_3;
    public const ALU_DEC2 = self::ALU_OPCODE_0 | self::ALU_OPCODE_1 | self::ALU_OPCODE_2 | self::ALU_OPCODE_3;
    public const ALU_CLC = self::ALU_OPCODE_4;
    public const ALU_STC = self::ALU_OPCODE_0 | self::ALU_OPCODE_4;
    public const ALU_MUL = self::ALU_OPCODE_1 | self::ALU_OPCODE_4;
    public const ALU_MULH = self::ALU_OPCODE_0 | self::ALU_OPCODE_1 | self::ALU_OPCODE_4;
    public const ALU_DIV = self::ALU_OPCODE_2 | self::ALU_OPCODE_4;
    public const ALU_DIVR = self::ALU_OPCODE_0 | self::ALU_OPCODE_2 | self::ALU_OPCODE_4;

    public static array $controlWords = [
        'fetch' => [
            'opcode' => OpCode::FETCH,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_0 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_1 => self::STORE_INSTRUCTION | self::OUTPUT_MEMORY | self::PC_COUNT,
                    ],
                ],
            ],
        ],
        'jmp' => [
            'opcode' => OpCode::JMP,
            'modes' => [
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR

                    ]
                ],
            ]
        ],
        'jeq' => [
            'opcode' => OpCode::JEQ,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jlt' => [
            'opcode' => OpCode::JLT,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jgt' => [
            'opcode' => OpCode::JGT,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jneg' => [
            'opcode' => OpCode::JNEG,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jovf' => [
            'opcode' => OpCode::JOVF,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jc' => [
            'opcode' => OpCode::JC,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'jz' => [
            'opcode' => OpCode::JZ,
            'modes' => [
                self::NO_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                self::NO_NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                self::NOT_JUMP => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'load' => [
            'opcode' => OpCode::LOAD,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_REGISTER | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'loadi' => [
            'opcode' => OpCode::LOADI,
            'modes' => [
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_ADDRESS | self::INDEX_OP | self::OUTPUT_ALU,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'loadbi' => [
            'opcode' => OpCode::LOADBI,
            'modes' => [
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_ADDRESS | self::INDEX_OP | self::OUTPUT_ALU,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::BW | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'loadb' => [
            'opcode' => OpCode::LOADB,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_REGISTER | self::BW | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::BW | self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::BW | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::BW | self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ]
            ],
        ],
        'store' => [
            'opcode' => OpCode::STORE,
            'modes' => [
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_MEMORY | self::OUTPUT_REGISTER | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_MEMORY | self::OUTPUT_REGISTER | self::PC_COUNT | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'storei' => [
            'opcode' => OpCode::STOREI,
            'modes' => [
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::INDEX_OP | self::OUTPUT_ALU,
                        self::STEP_3 => self::OUTPUT_REGISTER | self::STORE_MEMORY | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'swap' => [
            'opcode' => OpCode::SWAP,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_TDR | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::REGISTER_SWITCH | self::STORE_REGISTER | self::OUTPUT_REGISTER,
                        self::STEP_4 => self::OUTPUT_TDR | self::STORE_REGISTER | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'add' => [
            'opcode' => OpCode::ADD,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ADD | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ADD | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_ADD | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_5 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_ADD | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'mul' => [
            'opcode' => OpCode::MUL,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_TDR | self::OUTPUT_ALU | self::ALU_MULH,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                    ]
                ],
                // Encoder::MODE_IMMEDIATE => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                //         self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
                // Encoder::MODE_REGISTERINDIRECT => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                //         self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_4 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
                // Encoder::MODE_MEMORYDIRECT => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                //         self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                //         self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_5 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
            ]
        ],
        'div' => [
            'opcode' => OpCode::DIV,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_TDR | self::OUTPUT_ALU | self::ALU_DIVR,
                        self::STEP_3 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DIV | self::STEP_CLEAR,
                    ]
                ],
                // Encoder::MODE_IMMEDIATE => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                //         self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
                // Encoder::MODE_REGISTERINDIRECT => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                //         self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_4 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
                // Encoder::MODE_MEMORYDIRECT => [
                //     'steps' => [
                //         self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                //         self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                //         self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                //         self::STEP_5 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_MUL | self::STEP_CLEAR,
                //     ]
                // ],
            ]
        ],
        'adc' => [
            'opcode' => OpCode::ADC,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ADC | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ADC | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_ADC | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_5 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_ADC | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'sub' => [
            'opcode' => OpCode::SUB,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SUB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_SUB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SUB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_5 => self::STORE_REGISTER | self::USE_TD | self::OUTPUT_ALU | self::ALU_SUB | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'sbb' => [
            'opcode' => OpCode::SBB,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SBB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_REGISTERINDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SBB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SBB | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_MEMORYDIRECT => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_MEMORY,
                        self::STEP_4 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_5 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_SBB | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'inc' => [
            'opcode' => OpCode::INC,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INCA | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INCA | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'dec' => [
            'opcode' => OpCode::DEC,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DECA | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DECA | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'and' => [
            'opcode' => OpCode::AND,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_AND | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_AND | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'or' => [
            'opcode' => OpCode::OR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_OR | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_OR | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'xor' => [
            'opcode' => OpCode::XOR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_XOR | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_XOR | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'not' => [
            'opcode' => OpCode::NOT,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INVA | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'rol' => [
            'opcode' => OpCode::ROL,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ROL | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ROL | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'ror' => [
            'opcode' => OpCode::ROR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ROR | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_ROR | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'shl' => [
            'opcode' => OpCode::SHL,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_LSL | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_LSL | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'shr' => [
            'opcode' => OpCode::SHR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_LSR | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_LSR | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'cmp' => [
            'opcode' => OpCode::CMP,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::ALU_SUB | self::OUTPUT_ALU | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::ALU_SUB | self::OUTPUT_ALU | self::STEP_CLEAR,
                    ]
                ]
            ]
        ],
        'clc' => [
            'opcode' => OpCode::CLC,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::ALU_CLC | self::OUTPUT_ALU | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'stc' => [
            'opcode' => OpCode::STC,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::ALU_STC | self::OUTPUT_ALU | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'ldf' => [
            'opcode' => OpCode::LDF,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::OUTPUT_ALU_STAT | self::BW | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'stf' => [
            'opcode' => OpCode::STF,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::FLAGS_BUS_IN | self::OUTPUT_REGISTER | self::BW | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::REGISTER_SWITCH | self::FLAGS_BUS_IN | self::OUTPUT_REGISTER | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'lcr' => [
            'opcode' => OpCode::LCR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_REGISTER | self::CTRL_OUT | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'scr' => [
            'opcode' => OpCode::SCR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_CTRL | self::OUTPUT_REGISTER | self::STEP_CLEAR,
                    ]
                ],
                Encoder::MODE_IMMEDIATE => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_PC,
                        self::STEP_3 => self::STORE_TDR | self::OUTPUT_MEMORY | self::PC_COUNT,
                        self::STEP_4 => self::REGISTER_SWITCH | self::STORE_CTRL | self::OUTPUT_REGISTER | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'int' => [
            'opcode' => OpCode::INT,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_0 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,            // Set Address to value of SP
                        self::STEP_1 => self::STORE_MEMORY | self::OUTPUT_ALU_STAT,             // Push FLAGS to Stack
                        self::STEP_2 => self::STORE_ADDRESS | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DEC2,           // Decrement SP
                        self::STEP_3 => self::STORE_MEMORY | self::OUTPUT_PC,                   // Push PC to Stack
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DEC2,
                        self::STEP_5 => self::INT_OUT | self::STORE_ADDRESS,                    // LOAD Interrupt Vector Address to Address Bus
                        self::STEP_6 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,// JMP by setting PC to value in Memory
                    ]
                ],
            ]
        ],
        'rti' => [
            'opcode' => OpCode::RTI,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INC2,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY,                   // Pop PC from Stack
                        self::STEP_4 => self::STORE_ADDRESS | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INC2,
                        self::STEP_5 => self::FLAGS_BUS_IN | self::OUTPUT_MEMORY | self::STEP_CLEAR,             // Pop FLAGS from Stack
                    ]
                ],
            ]
        ],
        'push' => [
            'opcode' => OpCode::PUSH,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,
                        self::STEP_3 => self::REGISTER_SWITCH | self::STORE_MEMORY | self::OUTPUT_REGISTER,
                        self::STEP_4 => self::REGISTER_SWITCH | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DEC2 | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'pop' => [
            'opcode' => OpCode::POP,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INC2,   // Value in SP is INC and Stored in TD
                        self::STEP_3 => self::STORE_ADDRESS | self::OUTPUT_REGISTER,                                        // Set Address to value of SP
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_MEMORY | self::STEP_CLEAR,                      // Restore REG from MEMORY
                    ]
                ],
            ]
        ],
        'jsr' => [
            'opcode' => OpCode::JSR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_ADDRESS | self::OUTPUT_REGISTER,            // Set Address to value of SP
                        self::STEP_3 => self::REGISTER_SWITCH | self::STORE_MEMORY | self::OUTPUT_ALU | self::ALU_INC2, // Store PC + 2 to Memory
                        self::STEP_4 => self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_DEC2,                       // Decrement SP
                        self::STEP_5 => self::STORE_ADDRESS | self::OUTPUT_PC,                                          // Set Address to value of PC
                        self::STEP_6 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR                         // JMP by setting PC to value in Memory
                    ]
                ],
            ]
        ],
        'rsr' => [
            'opcode' => OpCode::RSR,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::REGISTER_SWITCH | self::STORE_ADDRESS | self::STORE_REGISTER | self::OUTPUT_ALU | self::ALU_INC2,
                        self::STEP_3 => self::STORE_PC | self::OUTPUT_MEMORY | self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'nop' => [
            'opcode' => OpCode::NOP,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::STEP_CLEAR,
                    ]
                ],
            ]
        ],
        'halt' => [
            'opcode' => OpCode::HALT,
            'modes' => [
                Encoder::MODE_REGISTER2REGISTER => [
                    'steps' => [
                        self::STEP_2 => self::HALT,
                    ]
                ],
            ]
        ],
    ];
}