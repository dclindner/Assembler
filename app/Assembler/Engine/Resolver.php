<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelType;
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
    private LabelHandler $labelHandler;

    public function __construct(private ParseResults $parseResults, private bool $hexdump = false, private bool $debug = false, private bool $print_results = false)
    {
        $this->currentInstruction = 1;
        $this->parseResults->state = "Resolving";
        $this->labelHandler = new LabelHandler($parseResults->labels);
    }

    public function resolver(): ParseResults
    {
        $this->fillInAddresses();
        $this->resolveGlobalLabels();
        $this->resolveExternReferences();
        $this->resolveLabelReferences();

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

    private function resolveGlobalLabels(): void
    {
        $this->debugLog("Resolving Global Labels\n");
        /** @var array<Label> $globals */
        $globals = $this->labelHandler->getLabelsByType(LabelType::Global);

        foreach($globals as $global) {
            if ($global->address !== 0) {
                $this->debugLog("Global Label {$global->value} (Include Id: {$global->includeId}) already has an address of 0x" . dechex($global->address) . ".\n");
                continue;
            }
            if ($candidate = $this->labelHandler->findLabelByString($global->value, LabelType::Local)) {
                $this->labelHandler->updateLabel($global, $candidate);
                $this->debugLog("Resolved Global Label {$global->value} (Include Id: {$global->includeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve Global Label {$global->value} (Include Id: {$global->includeId}) to a Local Label.\n");
            }
        }
    }

    private function resolveExternReferences(): void
    {
        $this->debugLog("Resolving .extern References\n");
        /** @var array<Label> $externs */
        $externs = $this->labelHandler->getLabelsByType(LabelType::Extern);

        foreach($externs as $extern) {
            if ($candidate = $this->labelHandler->findLabelByString($extern->value, LabelType::Global)) {
                $this->labelHandler->updateLabel($extern, $candidate);
                $this->debugLog("Resolved .extern label {$extern->value} (Include Id: {$extern->includeId}) to Global Label.\n");
            } else {
                $this->errorLog("Unable to resolve .extern label {$extern->value} (Include Id: {$extern->includeId}) to a Global Label.\n");
            }
        }
    }

    private function resolveLabelReferences(): void
    {
        $this->debugLog("Resolving Unresolved Label References\n");
        $unresolvedReferences = $this->labelHandler->getLabelsByType(LabelType::Unresolved);

        foreach($unresolvedReferences as $unresolved) {
            if ($resolved = $this->labelHandler->resolveLabel($unresolved)) {
                // $this->labelHandler->setAddressForLabel($resolved);
                $this->debugLog("Resolved Unresolved Label Reference {$unresolved->value} (Include Id: {$unresolved->includeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve Unresolved Label Reference {$unresolved->value} (Include Id: {$unresolved->includeId}) to a Local Label.\n");
            }
        }

        $this->debugLog("Resolving Label Reference Addresses\n");
        $references = $this->labelHandler->getLabelsByType(LabelType::Reference);

        foreach($references as $reference) {
            if ($resolved = $this->labelHandler->setAddressForLabel($reference)) {
                // $this->labelHandler->setAddressForLabel($resolved);
                $this->debugLog("Resolved Address for Label Reference {$reference->value} (Include Id: {$reference->includeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve address for Label Reference {$reference->value} (Include Id: {$reference->includeId}) to a Local Label.\n");
            }
        }
    }

    private function fillInAddresses(): void
    {
        $this->debugLog("Filling in Addresses for Instructions and Directives\n");

        $this->currentInstruction = 0;

        foreach($this->parseResults->instructions as $instruction ) {
            $this->currentInstruction++;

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
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.define') {
                    $dataAddress = $instruction->operands[1]->value;
                    $instruction->address = $dataAddress;
                    $this->debugLog("Updating Define Address: {$instruction}\n");
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.data') {
                    $dataAddress = $instruction->operands[0]->value;
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    $this->debugLog('Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");
                    continue;
                }

                if ($instruction->opcode->mnemonic === '.rodata') {
                    $dataAddress = $instruction->operands[0]->value;
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    $this->debugLog('Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");
                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog("Updating Instruction Address: {$instruction}\n");
                    if ($instruction->operands[0]->type === OperandType::Label) {
                        $instruction->operands[0]->value->address = $this->currentAddress;
                        $this->updateLabel($instruction->operands[0]->value);
                    }
                    continue;
                }

                if($instruction->opcode->mnemonic === '.code') {
                    if (\key_exists(0, $instruction->operands)) {
                        if ($this->currentAddress > $instruction->address) {
                            $this->errorLog('.code directive is behind current address 0x' . \dechex($this->currentAddress) . ".\n");
                            return;
                        }
                        $this->debugLog("Updating .code Segment: {$instruction}\n");
                        $this->currentAddress = $instruction->address;
                    } else {
                        // The address of this directive should be the current address.
                        $instruction->address = $this->currentAddress;
                    }
                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog("Updating .end Segment: {$instruction}\n");
                    continue;
                }
            }

            if ($instruction->type  === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $instruction->address = $this->currentAddress;
                $this->debugLog("Updating Instruction Address: {$instruction}\n");
                $this->currentAddress += $instruction->size;
                continue;
            }

            if ($instruction->type === InstructionType::DATA) {
                $instruction->address = $this->currentDataAddress;
                $instruction->operands[0]->value->address = $this->currentDataAddress;
                $this->debugLog('Setting DATA Address to: 0x' . \dechex($this->currentDataAddress) . "\n");
                $this->updateLabel($instruction->operands[0]->value);

                $this->currentDataAddress += $instruction->size;
                continue;
            }

        }
    }

    private function updateLabelOperands(): void
    {
        $this->currentInstruction = 0;

        $this->debugLog("Updating Label Operands\n");

        foreach($this->parseResults->instructions as $instruction ) {
            $this->currentInstruction++;

            if ($instruction->type === InstructionType::DIRECTIVE) continue;

            foreach($instruction->operands as $operand) {
                if ($operand->type === OperandType::Label) {
                    $foundLabel = $this->labelHandler->setAddressForLabel($operand->value);
                    
                    if($foundLabel) {
                        $operand->value->address = $foundLabel->address;
                        $this->debugLog("Updating Instruction Operand Immediate Address: {$instruction}\n");
                        continue;
                    }
                    $this->errorLog("A label reference ({$operand->value}) for an Immediate Address cannot be resolved.\n");
                }
                if ($operand->type === OperandType::LabelIndirect) {
                    $foundLabel = $this->labelHandler->setAddressForLabel($operand->value);
                    
                    if($foundLabel) {
                        $operand->value->address = $foundLabel->address;
                        $this->debugLog("Updating Instruction Operand MemoryDirect Address: {$instruction}\n");
                        continue;
                    }
                    $this->errorLog("A label reference for a MemoryDirect Address cannot be resolved.\n");
                }
                // if ($operand->type === OperandType::Text) {
                //     if ($this->labelHandler->findLabelByString($operand->value->value, LabelType::Unresolved, $operand->value->includeId)) {
                //         $this->debugLog("Updating Instruction Operand from Text to Label: {$instruction}\n");
                //         $candidate = $this->labelHandler->resolveLabel($operand->value);

                //         if (!$candidate) {
                //             $this->errorLog("A resolved label reference ({$operand->value}) cannot be resolved.\n");
                //             continue;
                //         }

                //         $operand->type = OperandType::Label;
                //         $operand->value = $candidate;
                //         $address = $this->getAddressForLabel($operand->value);
                        
                //         if(!is_null($address)) {
                //             $operand->value->address = $address;
                //             $this->debugLog("Updating Instruction Forward Reference Operand Immediate Address: {$instruction}\n");
                //             continue;
                //         }
                //     }
                    
                //     $this->errorLog("A label reference ({$operand->value}) cannot be resolved.\n");
                // }
            }
        }
    }

    private function getAddressForLabel(Label $value): int|null
    {
        $label = $this->labelHandler->findResolvableLableByString($value);

        if ($label) {
            return $label->address;
        }

        return null;
    }

    private function updateLabel(Label $label): void
    {
        if ($this->labelHandler->setAddressForLabel($label)) {
            $this->debugLog("Updating Label {$label->value} with address 0x".dechex($label->address)."\n");
            return;
        }

        $this->debugLog("Unable to update Label {$label->value} with address 0x".dechex($label->address)."\n");
    }
}