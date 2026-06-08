<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

class Resolver
{
    private int $currentAddress = 0x0000;
    private int $currentDataAddress = 0x0000;
    private bool $error;
    private int $currentInstruction;

    public function __construct(private string $outputFileName, private ParseResults $parseResults, private bool $hexdump = false, private bool $debug = false)
    {
        $this->error = true;
        $this->currentInstruction = 1;
    }

    public function resolver(): ParseResults
    {
        $this->fillInAddresses();
        $this->updateLabelOperands();
        $this->encodeInstructions();

        echo $this->parseResults;
        return $this->parseResults;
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

    private function fillInAddresses(): void
    {
        foreach($this->parseResults->instructions as $instruction ) {
            $this->debugLog("Processing Instruction: {$instruction}\n");

             if ($instruction->type === InstructionType::DIRECTIVE) {
                // Process a Directive
                if ($instruction->opcode->mnemonic === '.origin') {
                    $orgAddress = $instruction->operands[0]->value;
                    if ($this->currentAddress > $orgAddress) {
                        $this->errorLog('.origin directive is behind current address 0x' . \dechex($this->currentAddress) . ".\n");
                        return;
                    }
                    $this->currentAddress = $orgAddress;
                    $instruction->address = $orgAddress;
                    $this->debugLog('Setting ORIGIN Address to: 0x' . \dechex($orgAddress) . "\n");
                    $this->currentInstruction++;
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.data') {
                    $dataAddress = $instruction->operands[0]->value;
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    $this->debugLog('Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog("Updating Instruction Address: {$instruction}\n");
                    $this->updateLabel($instruction->operands[0]->value, $this->currentAddress);
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.code') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog("Updating .code Segment: {$instruction}\n");
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog("Updating .end Segment: {$instruction}\n");
                    $this->currentInstruction++;
                    continue;
                }
            }

            if ($instruction->type  === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $instruction->address = $this->currentAddress;
                $this->debugLog("Updating Instruction Address: {$instruction}\n");
                $this->currentAddress += $instruction->size;
                $this->currentInstruction++;
                continue;
            }

        }
    }

    private function updateLabelOperands(): void
    {
        $this->debugLog("Updating Label Operands\n");
        foreach($this->parseResults->instructions as $instruction ) {
            if ($instruction->type === InstructionType::DIRECTIVE) continue;
            foreach($instruction->operands as $operand) {
                if ($operand->type === OperandType::Label) {
                    $operand->type = OperandType::Immediate;
                    $operand->value = $this->getAddressForLabel($operand->value);
                    $this->debugLog("Updating Instruction Operand Immediate Address: {$instruction}\n");
                    continue;
                }
                if ($operand->type === OperandType::Text) {
                    $operand->type = OperandType::Immediate;
                    $operand->value = $this->getAddressForLabel($operand->value);
                    $this->debugLog("Updating Instruction Forward Reference Operand Immediate Address: {$instruction}\n");
                    continue;
                }
            }
        }
    }

    private function getAddressForLabel(string $value): int
    {
        foreach($this->parseResults->labels as $label) {
            if ($label->value === $value) {
                return $label->address;
            }
        }

        return 0;
    }

    private function updateLabel(string $value, int $address): void
    {
        foreach($this->parseResults->labels as $label) {
            if ($label->value === $value) {
                $label->address = $address;
                $this->debugLog("Updating Label {$value} with address 0x".dechex($address)."\n");
                return;
            }
        }
    }

    private function encodeInstructions(): void
    {
        foreach($this->parseResults->instructions as $instruction ) {
            $this->debugLog("Encoding Instruction: {$instruction}\n");

            if ($instruction->type  === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $dreg = 0;
                $sreg = 0;
                $secondOperand = null;

                $opcode = $instruction->opcode->code << 8;

                if (\array_key_exists(0, $instruction->operands)) {
                    if ($instruction->operands[0]->type === OperandType::Register) {
                        $dreg = $this->getRegisterBits($instruction->operands[0]->value);
                        $opcode |= $dreg;

                        if(count($instruction->operands) === 1) {
                            $opcode |= $dreg << 4;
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
                        $opcode |= $sreg << 4;
                    }

                    if ($instruction->operands[1]->type === OperandType::RegisterIndirect) {
                        $sreg = $this->getRegisterBits($instruction->operands[1]->value);
                        $opcode |= 0b0010 << 14;
                        $opcode |= $sreg << 4;
                    }

                    if ($instruction->operands[1]->type === OperandType::MemoryIndirect) {
                        $secondOperand = $instruction->operands[1]->value;
                        $opcode |= 0b0011 << 14;
                        $opcode |= $dreg << 4;
                    }
                    
                    if ($instruction->operands[1]->type === OperandType::Immediate) {
                        if ($instruction->opcode->swap) {
                            $opcode |= 4 << 4;
                        } else {
                            $opcode |= $dreg << 4;
                        }
                        $secondOperand = $instruction->operands[1]->value;
                        $opcode |= 0b0001 << 14;
                    }

                }

                $instruction->encoding[] = $opcode;
                if ($secondOperand) {
                    $instruction->encoding[] = $secondOperand;
                }
                continue;
            }

        }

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
            'Dh' => 11,
            'Dl' => 7,
        ];

        return $registers[$register];
    }

}