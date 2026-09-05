<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\AddressMode;
use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\ParseResults;
use App\Interpreter\Engine\Interpreter;
use Closure;
use Exception;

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
    private LabelHandler $label_handler;

    public const MODE = 14;
    public const OPCODE = 8;
    public const SMODE = 4;
    public const DMODE = 0;

    public const MODE_IMPLIED = 0b00;
    public const MODE_REGISTER2REGISTER = 0b00;
    public const MODE_IMMEDIATE = 0b01;
    public const MODE_REGISTERINDIRECT = 0b10;
    public const MODE_MEMORYDIRECT = 0b11;
    
    private int $currentInstruction;

    public function __construct(private ParseResults $parseResults, private Config $config)
    {
        $this->currentInstruction = 0;
        $this->parseResults->state = "Encoding";
        $this->label_handler = new LabelHandler($this->parseResults->labels);
    }
    
    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     * @return void
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->config->debug) {
            $message = $provider();
            echo 'DEBUG: Encoder: Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ' . $message;
        }
    }

    /**
     * Encode - Builds the required opcode given the parsed and resolved information 
     * contained in the instruction and its operands.
     *
     * @return ParseResults
     */
    public function encode(): ParseResults
    {
        foreach($this->parseResults->instructions as $index => $instruction ) {
            $this->currentInstruction = $index;

            if ($instruction->type === InstructionType::DATA) {
                $data = array_slice($instruction->operands, 1);
                $this->debugLog(fn(): string => "Processing Data Operands: " . \implode(", ", $data) . "\n");
                $funnel = [];

                for($i = 0; $i < count($data); $i++) {
                    $value = $data[$i];

                    if ($value->isDataByte()) {
                        $byte = $value->value;
                        $funnel[] = $byte;
                    } elseif ($value->isDataWord()) {
                        $funnel[] = $value->value & 0xFF;
                        $funnel[] = ($value->value & 0xFF00) >> 8;
                    } elseif ($value->isDataString()) {
                        $chunks = str_split($value->value);
                        
                        for ($c = 0; $c < count($chunks); $c++) {
                            $funnel[] = ord($chunks[$c]);
                        }
                    } elseif ($value->isExpression()) {
                        $interpreter = new Interpreter($value->value, $this->label_handler);
                        $result = $interpreter->interpret()->value;

                        $funnel[] = $result & 0xFF;
                        $funnel[] = ($result & 0xFF00) >> 8;
                    }
                }

                $instruction->encoding = $funnel;
            
                $this->debugLog(fn(): string => "Encoded Instruction: \n{$instruction}\n");
                continue;
            }

            if ($instruction->type !== InstructionType::INSTRUCTION) {
                continue;
            }

            // Process an Instruction
            $smode = 0;
            /** @var int|null $secondOperand */
            $secondOperand = null;

            /**
             * OpCode Format:
             *   MM CCCCCC SSSS DDDD
             *      - 2 bits Address Mode / JMP Conditions
             *      - 6 bits OpCode
             *      - 4 bits SMODE / INC/DEC/SH/RO Amount
             *      - 4 bits DMODE
             */
            $opcode = $instruction->opcode->code << self::OPCODE;

            /**
             * First Operand Handling
             */
            if (\array_key_exists(0, $instruction->operands)) {
                if (($instruction->operands[0]->isRegister2Register() || $instruction->operands[0]->isRegisterIndirect()) && $instruction->operands[0]->isRegister()) {
                    $opcode |= $instruction->operands[0]->value->id();
                } elseif ($instruction->operands[0]->isMemoryDirect() || $instruction->operands[0]->isImmediate()) {
                    if ($instruction->operands[0]->isLabel()) {
                        $secondOperand = $instruction->operands[0]->value->value;
                    } elseif ($instruction->operands[0]->isExpression()) {
                        // Evaluate expression
                        if (is_null($instruction->operands[0]->value->value)) {
                            $interpreter = new Interpreter($instruction->operands[0]->value, $this->label_handler);
                            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                            $instruction->operands[0]->value->value = $interpreter->interpret()->value;
                        }
                        $secondOperand = $instruction->operands[0]->value->value;
                    } elseif ($instruction->operands[0]->isNumber()) {
                        $secondOperand = $instruction->operands[0]->value;
                    }
                }

                if ($instruction->operands[0]->isImmediate()) {
                    $opcode |= self::MODE_IMMEDIATE << self::MODE;
                }

                if ($instruction->operands[0]->isMemoryDirect()) {
                    $opcode |= self::MODE_MEMORYDIRECT << self::MODE;
                }

                if ($instruction->operands[0]->mode === AddressMode::RegisterIndirect) {
                    $opcode |= self::MODE_REGISTERINDIRECT << self::MODE;
                }
            }

            /**
             * DCODE - A static value to be encoded into DMODE
             */
            if (! is_null($instruction->opcode->dcode)) {
                $opcode |= $instruction->opcode->dcode;
            }

            /**
             * Second Operand Handling
             */
            if (\array_key_exists(1, $instruction->operands)) {
                if ($instruction->operands[1]->isRegister2Register() && $instruction->operands[1]->isRegister()) {
                    if (\array_key_exists(2, $instruction->operands)) {
                        // A Third Operand is only used for Indexed Instructions.
                        // This handling is specifically required for STOREI instructions since
                        // the order of register operands are reversed from LOADI instructions.
                        // In the case of LOADI instructions, SMODE is actually handled by the
                        // RegisterIndirect handler below.  As such, order is important in
                        // Indexed operations.
                        // For STOREI instructions, the second operand is actually a placeholder 
                        // for the Index Register Ix, but is not needed for instruction encoding.
                        // The third operand will be be the true Source register, in this case.
                        if ($instruction->operands[2]->isRegister()) {
                            $smode = $instruction->operands[2]->value->id();
                        }
                    } else {
                        $smode = $instruction->operands[1]->value->id();
                    }

                    $opcode |= $smode << self::SMODE;
                } elseif ($instruction->operands[1]->isRegisterIndirect() && $instruction->operands[1]->isRegister()) {
                    $smode = $instruction->operands[1]->value->id();
                    $opcode |= self::MODE_REGISTERINDIRECT << self::MODE;
                    $opcode |= $smode << self::SMODE;
                } elseif ($instruction->operands[1]->isMemoryDirect()) {
                    $opcode |= self::MODE_MEMORYDIRECT << self::MODE;
                    $opcode |= $smode << self::SMODE;
                    if ($instruction->operands[1]->isLabel()) {
                        $secondOperand = $instruction->operands[1]->value->value;
                    } elseif ($instruction->operands[1]->isExpression()) {
                        // Evaluate Expression
                        if (is_null($instruction->operands[1]->value->value)) {
                            $interpreter = new Interpreter($instruction->operands[1]->value, $this->label_handler);
                            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                            $instruction->operands[1]->value->value = $interpreter->interpret()->value;
                        }
                        $secondOperand = $instruction->operands[1]->value->value;
                    } elseif ($instruction->operands[1]->isNumber()) {
                        $secondOperand = $instruction->operands[1]->value;
                    }
                } elseif ($instruction->operands[1]->isImmediate()) {
                    $opcode |= self::MODE_IMMEDIATE << self::MODE;

                    if (!is_null($instruction->opcode->scode)) {
                        $opcode |= $instruction->opcode->scode << self::SMODE;
                    }
                
                    if ($instruction->operands[1]->isLabel()) {
                        $secondOperand = $instruction->operands[1]->value->value;
                    } elseif ($instruction->operands[1]->isExpression()) {
                        // Evaluate Expression
                        if (is_null($instruction->operands[1]->value->value)) {
                            $interpreter = new Interpreter($instruction->operands[1]->value, $this->label_handler);
                            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                            $instruction->operands[1]->value->value = $interpreter->interpret()->value;
                        }
                        $secondOperand = $instruction->operands[1]->value->value;
                    } elseif ($instruction->operands[1]->isNumber()) {
                        if ($instruction->opcode->embed) {
                            // Embed the second operand into SMODE.
                            $opcode |= $instruction->operands[1]->value << self::SMODE;
                        } else {
                            $secondOperand = (int) $instruction->operands[1]->value;
                        }
                    }
                }
            } else {
                /**
                 * SCODE - A static value to be encoded into SMODE
                 */
                if (!is_null($instruction->opcode->scode)) {
                    $opcode |= $instruction->opcode->scode << self::SMODE;
                }

                /**
                 * Some instructions need to embed immediate values into SMODE, but when there
                 * isn't a Second Operand (no Immediate Value), the default condition
                 * must be to set this value to 1.
                 */
                if ($instruction->opcode->embed) {
                        $opcode |= 1 << self::SMODE;
                }
            }

            $instruction->encoding[] = $opcode;

            if (! is_null($secondOperand)) {
                $instruction->encoding[] = $secondOperand;
            }
            
            $this->debugLog(fn(): string => "Encoded Instruction: \n{$instruction}\n");
            continue;
        }

        return $this->parseResults;

    }
}