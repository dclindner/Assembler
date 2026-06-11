<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

/**
 * Encoder Class
 * This class is responsible for encoding the resultant instructions with their machine code
 * equivalents.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Encoder
{
    public const MODE = 14;
    public const OPCODE = 8;
    public const SREG = 4;
    public const DREG = 0;

    public const MODE_REGISTER2REGISTER = 0b00;
    public const MODE_IMMEDIATE = 0b01;
    public const MODE_REGISTERINDIRECT = 0b10;
    public const MODE_MEMORYINDIRECT = 0b11;
    
    private bool $error;
    private int $currentInstruction;

    public function __construct(private ParseResults $parseResults, private bool $hexdump = false, private bool $debug = false, private bool $print_results = false)
    {
        $this->error = true;
        $this->currentInstruction = 1;
        $this->parseResults->state = "Encoding";
    }
    
    private function debugLog(string $message): void
    {
        if ($this->debug) {
            echo 'DEBUG: Line: ' . $this->currentInstruction . ': ' . $message;
        }
    }

    private function errorLog(string $message): void
    {
        if ($this->error) {
            echo 'ERROR: Line: ' . $this->currentInstruction . ': ' . $message;
        }
    }

    public function encode(): ParseResults
    {
        foreach($this->parseResults->instructions as $instruction ) {
            $this->debugLog("Encoding Instruction: {$instruction}\n");

            if ($instruction->type  === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $dreg = 0;
                $sreg = 0;
                $secondOperand = null;

                //
                // Format:
                //   MM CCCCCC SSSS DDDD
                //      - 2 bits Address Mode
                //      - 6 bits OpCode
                //      - 4 bits SREG
                //      - 4 bits DREG
                //
                $opcode = $instruction->opcode->code << self::OPCODE;

                if (\array_key_exists(0, $instruction->operands)) {
                    if ($instruction->operands[0]->type === OperandType::Register) {
                        $dreg = $this->getRegisterBits($instruction->operands[0]->value);
                        $opcode |= $dreg;

                        // Copy DREG to SREG
                        if(count($instruction->operands) === 1) {
                            $opcode |= $dreg << self::SREG;
                        }
                    }

                    if ($instruction->operands[0]->type === OperandType::Immediate) {
                        $secondOperand = $instruction->operands[0]->value;
                    }
                }

                // Second Operand

                if (\array_key_exists(1, $instruction->operands)) {
                    if ($instruction->operands[1]->type === OperandType::Register) {
                        $sreg = $this->getRegisterBits($instruction->operands[1]->value);
                        $opcode |= $sreg << self::SREG;
                    }

                    if ($instruction->operands[1]->type === OperandType::RegisterIndirect) {
                        $sreg = $this->getRegisterBits($instruction->operands[1]->value);
                        $opcode |= self::MODE_REGISTERINDIRECT << self::MODE;
                        $opcode |= $sreg << self::SREG;
                    }

                    if ($instruction->operands[1]->type === OperandType::MemoryIndirect) {
                        $secondOperand = $instruction->operands[1]->value;
                        $opcode |= self::MODE_MEMORYINDIRECT << self::MODE;
                        $opcode |= $dreg << self::SREG;
                    }
                    
                    if ($instruction->operands[1]->type === OperandType::Immediate) {
                        if ($instruction->opcode->swap) {
                            $opcode |= $this->getRegisterBits('SW') << self::SREG;
                        } else {
                            $opcode |= $dreg << self::SREG;
                        }
                        $secondOperand = $instruction->operands[1]->value;
                        $opcode |= self::MODE_IMMEDIATE << self::MODE;
                    }

                }

                $instruction->encoding[] = $opcode;

                if (!is_null($secondOperand)) {
                    $instruction->encoding[] = $secondOperand;
                }
                continue;
            }

        }

        if ($this->print_results) {
            echo $this->parseResults;
            echo "\n";
        }

        return $this->parseResults;

    }

    private function getRegisterBits(string $register): int
    {
        $registers = [
            'Ax' => 0,
            'Bx' => 1,
            'Cx' => 2,
            'Dx' => 3,
            'SW' => 4,
            'Ix' => 5,
            'SP' => 6,
            'Dl' => 7,
            'Dh' => 11,
        ];

        return $registers[$register];
    }
}