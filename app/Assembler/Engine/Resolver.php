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

    public function resolver(): void
    {
        $this->fillInAddresses();
        $this->updateLabelOperands();
        echo $this->parseResults;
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
                    $this->currentAddress =  $orgAddress;
                    $this->debugLog('Setting ORIGIN Address to: 0x' . \dechex($orgAddress) . "\n");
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

}