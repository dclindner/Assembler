<?php

namespace App\Assembler\Engine;

use App\Assembler\Types\InstructionType;
use App\Assembler\Types\OperandType;
use App\Assembler\Types\ParseResults;

/**
 * Resolver Class
 * This class is responsible for the resolution of addressing each instruction, directives and, in particular, labels.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Resolver
{

    private int $currentAddress = 0x0000;
    private int $currentDataAddress = 0x0000;
    private int $currentBaseAddress = 0x0000;
    
    private int $currentInstruction;

    public function __construct(private ParseResults $parseResults, private bool $hexdump = false, private bool $debug = false, private bool $print_results = false)
    {
        $this->currentInstruction = 1;
        $this->parseResults->state = "Resolving";
    }

    public function resolver(): ParseResults
    {
        $this->fillInAddresses();
        $this->updateLabelOperands();

        if ($this->print_results) {
            echo $this->parseResults;
            echo "\n";
        }
        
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
        $this->parseResults->errors++;
        echo 'ERROR: Line: ' . $this->currentInstruction . ': ' . $message;
    }

    private function fillInAddresses(): void
    {
        foreach($this->parseResults->instructions as $instruction ) {
            // $this->debugLog("Processing Instruction: {$instruction}\n");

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
                    // $this->debugLog('Setting ORIGIN Address to: 0x' . \dechex($orgAddress) . "\n");
                    $this->currentInstruction++;
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.define') {
                    $dataAddress = $instruction->operands[1]->value;
                    $instruction->address = $dataAddress;
                    // $this->debugLog("Updating Define Address: {$instruction}\n");
                    $this->currentInstruction++;
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.data') {
                    $dataAddress = $instruction->operands[0]->value;
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    // $this->debugLog('Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");
                    $this->currentInstruction++;
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.rodata') {
                    $dataAddress = $instruction->operands[0]->value;
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    // $this->debugLog('Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    $instruction->address = $this->currentAddress;
                    // $this->debugLog("Updating Instruction Address: {$instruction}\n");
                    $this->updateLabel($instruction->operands[0]->value, $this->currentAddress);
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.code') {
                    if (\key_exists(0, $instruction->operands)) {
                        if ($this->currentAddress > $instruction->address) {
                            $this->errorLog('.code directive is behind current address 0x' . \dechex($this->currentAddress) . ".\n");
                            return;
                        }
                        // $this->debugLog("Updating .code Segment: {$instruction}\n");
                        $this->currentAddress = $instruction->address;
                    } else {
                        // The address of this directive should be the current address.
                        $instruction->address = $this->currentAddress;
                    }
                    $this->currentInstruction++;
                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    $instruction->address = $this->currentAddress;
                    // $this->debugLog("Updating .end Segment: {$instruction}\n");
                    $this->currentInstruction++;
                    continue;
                }
            }

            if ($instruction->type  === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $instruction->address = $this->currentAddress;
                // $this->debugLog("Updating Instruction Address: {$instruction}\n");
                $this->currentAddress += $instruction->size;
                $this->currentInstruction++;
                continue;
            }

            if ($instruction->type === InstructionType::DATA) {
                $instruction->address = $this->currentDataAddress;
                // $this->debugLog('Setting DATA Address to: 0x' . \dechex($this->currentDataAddress) . "\n");
                $this->updateLabel($instruction->operands[0]->value, $this->currentDataAddress);

                // Assumes Word Alignment, allocating two bytes per data value.
                // TODO: Handle both DW & DB values.
                $this->currentDataAddress += $instruction->size;
                // $this->currentDataAddress += (count($instruction->operands) - 1) << 1;
                $this->currentInstruction++;
                continue;
            }

        }
    }

    private function updateLabelOperands(): void
    {
        // $this->debugLog("Updating Label Operands\n");
        foreach($this->parseResults->instructions as $instruction ) {
            if ($instruction->type === InstructionType::DIRECTIVE) continue;
            foreach($instruction->operands as $operand) {
                if ($operand->type === OperandType::Label) {
                    // $operand->type = OperandType::Immediate;
                    $address = $this->getAddressForLabel($operand->value);
                    
                    if($address) {
                        $operand->value = $address;
                        // $this->debugLog("Updating Instruction Operand Immediate Address: {$instruction}\n");
                        continue;
                    }
                    $this->errorLog("A label reference ({$operand->value}) for an Immediate Address cannot be resolved.\n");
                }
                if ($operand->type === OperandType::LabelIndirect) {
                    // $operand->type = OperandType::MemoryDirect;
                    $address = $this->getAddressForLabel($operand->value);
                    
                    if($address) {
                        $operand->value = $address;
                        // $this->debugLog("Updating Instruction Operand MemoryDirect Address: {$instruction}\n");
                        continue;
                    }
                    $this->errorLog("A label reference for a MemoryDirect Address cannot be resolved.\n");
                }
                if ($operand->type === OperandType::Text) {
                    $operand->type = OperandType::Label;
                    $address = $this->getAddressForLabel($operand->value);
                    
                    if($address) {
                        $operand->value = $address;
                        // $this->debugLog("Updating Instruction Forward Reference Operand Immediate Address: {$instruction}\n");
                        continue;
                    }
                    $this->errorLog("A label reference ({$operand->value}) cannot be resolved.\n");
                }
            }
        }
    }

    private function getAddressForLabel(string $value): int|null
    {
        foreach($this->parseResults->labels as $label) {
            if ($label->value === $value) {
                return $label->address;
            }
        }

        return null;
    }

    private function updateLabel(string $value, int $address): void
    {
        foreach($this->parseResults->labels as $label) {
            if ($label->value === $value) {
                $label->address = $address;
                // $this->debugLog("Updating Label {$value} with address 0x".dechex($address)."\n");
                return;
            }
        }
    }

}