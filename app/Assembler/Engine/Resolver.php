<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Config;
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
    private int $currentInstruction;
    private LabelHandler $labelHandler;

    public function __construct(private ParseResults $parseResults, private Config $config)
    {
        $this->currentInstruction = 1;
        $this->parseResults->state = "Resolving";
        $this->labelHandler = new LabelHandler($parseResults->labels);
    }

    /**
     * Resolver
     * This class is responsible for resolving (Linking) addresses for each machine instruction, and resolve
     * labels to their source.
     *
     * @return ParseResults
     */
    public function resolver(): ParseResults
    {
        $this->fillInAddresses();
        $this->resolveGlobalLabels();
        $this->resolveExternReferences();
        $this->resolveLabelReferences();

        if ($this->config->printResults) {
            echo $this->parseResults;
            echo "\n";
        }

        return $this->parseResults;
    }

    private function debugLog(string $message): void
    {
        if ($this->config->debug) {
            echo 'DEBUG: Line: ' . $this->currentInstruction . ': ' . $message;
        }
    }

    private function errorLog(string $message): void
    {
        $this->parseResults->errors++;
        echo 'ERROR: Line: ' . $this->currentInstruction . ': ' . $message;
    }

    /**
     * Resolve Global Labels
     * This function resolves Global Label addressing to its local source.  For each Global label, there must
     * be a local source onwhich it is mapped.
     *
     * @return void
     */
    private function resolveGlobalLabels(): void
    {
        $this->debugLog("Resolving Global Labels\n");
        $globals = $this->labelHandler->getLabelsByType(LabelType::Global);

        foreach($globals as $global) {
            if ($global->value !== 0) {
                // .defines are handled as global labels, with pre-defined values.
                $this->debugLog("Global Label {$global->name} (Include Id: {$global->scopeId}) already has a value of 0x" . dechex($global->value) . ".\n");
                continue;
            }

            if ($candidate = $this->labelHandler->findLabelByString($global->name, LabelType::Local, $global->localId)) {
                $this->labelHandler->updateLabel($global, $candidate);
                $this->debugLog("Resolved Global Label {$global->name} (Include Id: {$global->scopeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve Global Label {$global->name} (Include Id: {$global->scopeId}) to a Local Label.\n");
            }
        }
    }

    /**
     * Resolve Extern References
     * This function resolves all .extern declarations to a global label.  As all local references to global labels
     * must be resolved through a locally defined extern definition, all labels resolve to another label in the same
     * file.
     *
     * @return void
     */
    private function resolveExternReferences(): void
    {
        $this->debugLog("Resolving .extern References\n");
        $externs = $this->labelHandler->getLabelsByType(LabelType::Extern);

        foreach($externs as $extern) {
            if ($candidate = $this->labelHandler->findLabelByString($extern->name, LabelType::Global)) {
                $this->labelHandler->updateLabel($extern, $candidate);
                $this->debugLog("Resolved .extern label {$extern->name} (Include Id: {$extern->scopeId}) to Global Label.\n");
            } else {
                $this->errorLog("Unable to resolve .extern label {$extern->name} (Include Id: {$extern->scopeId}) to a Global Label.\n");
            }
        }
    }

    /**
     * Resolve Label References
     * This function resolves all local references to a local label or an Extern Label.
     *
     * @return void
     */
    private function resolveLabelReferences(): void
    {
        $this->debugLog("Resolving Unresolved Label References\n");
        $unresolvedReferences = $this->labelHandler->getLabelsByType(LabelType::Unresolved);

        foreach($unresolvedReferences as $unresolved) {
            if ($resolved = $this->labelHandler->resolveLabel($unresolved)) {
                $this->debugLog("Resolved Unresolved Label Reference {$unresolved->name} (Include Id: {$unresolved->scopeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve Unresolved Label Reference {$unresolved->name} (Include Id: {$unresolved->scopeId}) to a Local Label.\n");
            }
        }

        $this->debugLog("Resolving Label Reference Addresses\n");

        $references = $this->labelHandler->getLabelsByType(LabelType::Reference);

        foreach($references as $reference) {
            if ($candidate = $this->labelHandler->findLabelByString($reference->name, [LabelType::Local, LabelType::Extern], $reference->scopeId)) {
                $this->labelHandler->updateLabel($reference, $candidate);
                $this->debugLog("Resolved Address for Label Reference {$candidate->name} (Include Id: {$candidate->scopeId}) to Local Label.\n");
            } else {
                $this->errorLog("Unable to resolve address for Label Reference {$reference->name} (Include Id: {$reference->scopeId}) to a Local Label.\n");
            }
        }
    }

    /**
     * Fill In Addresses
     * This function traverses all instructions and directives, and assigns address to each.
     *
     * @return void
     */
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
                        $instruction->operands[0]->value->value = $this->currentAddress;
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

            if ($instruction->type === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $instruction->address = $this->currentAddress;
                $this->debugLog("Updating Instruction Address: {$instruction}\n");
                $this->currentAddress += $instruction->size;
                continue;
            }

            if ($instruction->type === InstructionType::DATA) {
                $instruction->address = $this->currentDataAddress;
                $instruction->operands[0]->value->value = $this->currentDataAddress;
                $this->debugLog('Setting DATA Address to: 0x' . \dechex($this->currentDataAddress) . "\n");
                $this->updateLabel($instruction->operands[0]->value);

                $this->currentDataAddress += $instruction->size;
                continue;
            }
        }
    }

    private function updateLabel(Label $label): void
    {
        if ($this->labelHandler->setValueForLabel($label)) {
            $this->debugLog("Updating Label {$label->name} with value 0x".dechex($label->value)."\n");
            return;
        }

        $this->debugLog("Unable to update Label {$label->name} with value 0x".dechex($label->value)."\n");
    }
}