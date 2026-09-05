<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Config;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\ParseResults;
use App\Interpreter\Engine\Interpreter;
use Closure;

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

    private int $currentEndAddress = 0x0000;

    private int $currentDataAddress = 0x0000;

    private bool $autoDataAddress = false;

    private int $currentInstruction;

    private LabelHandler $labelHandler;

    private bool $includeLine;

    public function __construct(private ParseResults $parseResults, private Config $config)
    {
        $this->currentInstruction = 0;
        $this->parseResults->state = "Resolving";
        $this->labelHandler = new LabelHandler($parseResults->labels);
        $this->includeLine = true;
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

        $this->includeLine = false;

        $this->resolveGlobalLabels();
        $this->resolveExternReferences();
        $this->resolveLabelReferences();
        $this->resolveExpressions();
        // Now go back through unresolved labels and references.
        $this->resolveGlobalLabels();
        $this->resolveExternReferences();
        $this->resolveLabelReferences();

        if ($this->config->printResults) {
            echo $this->parseResults;
            echo "\n";
        }

        return $this->parseResults;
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
            $line = $this->includeLine ? ('Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ') : "";
            $message = $provider();
            echo 'DEBUG: Resolver: ' . $line . $message;
        }
    }

    private function errorLog(string $message): void
    {
        $this->parseResults->errors++;
        echo 'ERROR: Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ' . $message;
    }

    /**
     * Resolve Expressions
     * 
     * Some expressions rely on identifiers (labels) within the expression.  These can only be resolved after
     * labels resolution is complete.  These expressions are handled here.
     *
     * @return void
     */
    private function resolveExpressions(): void
    {
        $this->debugLog(fn(): string => "Filling in Addresses for Instructions and Directives\n");

        $this->currentInstruction = 0;

        foreach($this->parseResults->instructions as $index => $instruction ) {
            $this->currentInstruction = $index;

            if ($instruction->type !== InstructionType::DIRECTIVE) continue;

            if ($instruction->opcode->mnemonic !== '.define') continue;

            if (! $instruction->operands[0]->isLabel()) continue;

            if ($instruction->operands[0]->value->type !== LabelType::Local) continue;

            if (! $instruction->operands[1]->isExpression()) continue;
        
            if (is_null($instruction->operands[1]->value->value)) {
                $interpreter = new Interpreter($instruction->operands[1]->value, $this->labelHandler);
                $result = $interpreter->interpret()->value;
                /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                $instruction->operands[1]->value->value = $result;
            }
            
            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
            $instruction->operands[0]->value->value = $instruction->operands[1]->value->value;
            $instruction->operands[0]->value->state = LabelState::Resolved;
            $this->debugLog(fn(): string => "Updating Define Expression:\n{$instruction}\n");
        }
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
        $this->debugLog(fn() => "Resolving Global Labels\n");
        $globals = $this->labelHandler->getLabelsByType(LabelType::Global);

        foreach($globals as $global) {
            if ($global->state === LabelState::Resolved) {
                // .defines are handled as global labels, with pre-defined values.
                $this->debugLog(fn(): string => "Global Label '{$global->name}' (Local Id: {$global->localId}) already has a value of 0x" . dechex($global->value) . ".\n");
                continue;
            }

            $candidate = $this->labelHandler->findLabelByString($global->name, LabelType::Local, $global->localId);

            if (\is_null($candidate)) {
                $this->errorLog("Unable to resolve Global Label '{$global->name}' (Local Id: {$global->localId}) to a Local Label.\n");
                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                $this->debugLog(fn(): string => "Unable to find a resolved Local Label '{$global->name}' (Local Id: {$global->localId}) for a Global Label.\n");
                continue;
            }

            $this->labelHandler->updateLabel($global, $candidate);
            $this->debugLog(fn(): string => "Resolved Global Label '{$global->name}' (Local Id: {$global->localId}) to Local Label.\n");
        }
    }

    /**
     * Resolve Extern References
     * This function resolves all .extern declarations to a global label.  All local references to global labels
     * must be resolved through a locally defined .extern definition.
     *
     * @return void
     */
    private function resolveExternReferences(): void
    {
        $this->debugLog(fn() => "Resolving .extern References\n");
        $externs = $this->labelHandler->getLabelsByType(LabelType::Extern);

        foreach($externs as $extern) {
            if ($extern->state === LabelState::Resolved) continue;

            $candidate = $this->labelHandler->findLabelByString($extern->name, LabelType::Global);

            if (is_null($candidate)) {
                $this->errorLog("Unable to resolve .extern label '{$extern->name}' (Local Id: {$extern->localId}) to a Global Label.\n");
                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                $this->debugLog(fn(): string => "Unable to find a resolved Global Label '{$extern->name}' (Local Id: {$extern->localId}) for Extern Label.\n");
                continue;
            }

            $this->labelHandler->updateLabel($extern, $candidate);
            $this->debugLog(fn(): string => "Resolved .extern label '{$extern->name}' (Local Id: {$extern->localId}) to Global Label.\n");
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
        $this->debugLog(fn() => "Resolving Label Reference Addresses\n");

        $references = $this->labelHandler->getLabelsByType(LabelType::Reference);

        foreach($references as $reference) {
            if ($reference->state === LabelState::Resolved) continue;

            $candidate = $this->labelHandler->findLabelByString($reference->name, [LabelType::Local, LabelType::Extern], $reference->scopeId);

            if (\is_null($candidate)) {
                $this->errorLog("Unable to resolve a Label Reference '{$reference->name}' (Local Id: {$reference->localId}) to a Local Label.\n");
                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                $this->debugLog(fn(): string => "Unable to find a resolved Local/Extern Label '{$reference->name}' (Local Id: {$reference->localId}) for Extern Label.\n");
                continue;
            }

            $this->labelHandler->updateLabel($reference, $candidate);
            $this->debugLog(fn(): string => "Resolved Address for Label Reference '{$reference->name}' (Local Id: {$reference->localId}) to Local Label.\n");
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
        $this->debugLog(fn(): string => "Filling in Addresses for Instructions and Directives\n");

        $this->currentInstruction = 0;

        foreach($this->parseResults->instructions as $index => $instruction ) {
            $this->currentInstruction = $index;

             if ($instruction->type === InstructionType::DIRECTIVE) {
                // Process a Directive
                if ($instruction->opcode->mnemonic === '.origin') {
                    if ($instruction->operands[0]->isImmediate() && $instruction->operands[0]->isNumber()) {
                        $orgAddress = $instruction->operands[0]->value;
                        if ($this->currentAddress > $orgAddress) {
                            $this->errorLog('.origin directive is behind current address 0x' . \dechex($this->currentAddress) . ".\n");

                            return;
                        }
                        $this->currentAddress = $orgAddress;
                        $instruction->address = $orgAddress;
                        $this->debugLog(fn(): string => 'Setting ORIGIN Address to: 0x' . \dechex($orgAddress) . "\n");
                    }

                    continue;
                }

                // if ($instruction->opcode->mnemonic === '.define') {
                //     if ($instruction->operands[1]->isData()) {
                //         $dataAddress = $instruction->operands[1]->value;
                //         // $instruction->address = $dataAddress;
                //         $this->debugLog(fn(): string => "Updating Define Address:\n{$instruction}\n");
                //     }

                //     continue;
                // }

                if ($instruction->opcode->mnemonic === '.rodata') {
                    $dataAddress = $instruction->address;
                    if (is_null($dataAddress) || $dataAddress === 0) {
                        // Auto Assignment - Store data from .end address onward.
                        $dataAddress = 0;
                        $this->autoDataAddress = true;
                    }
                    $this->currentDataAddress = $dataAddress;
                    $instruction->address = $dataAddress;
                    $this->debugLog(fn(): string => 'Setting DATA Address to: 0x' . \dechex($dataAddress) . "\n");

                    continue;
                }

                if($instruction->opcode->mnemonic === '.label') {
                    $instruction->address = $this->currentAddress;
                    $this->debugLog(fn(): string => "Updating Instruction Address:\n{$instruction}\n");
                    if ($instruction->operands[0]->isLabel()) {
                        /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                        $instruction->operands[0]->value->value = $this->currentAddress;
                        $instruction->operands[0]->value->state = LabelState::Resolved;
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
                        $this->debugLog(fn(): string => "Updating .code Segment:\n{$instruction}\n");
                        if (\is_null($instruction->address)) {
                            $this->errorLog(".code directive contains an invalid address.\n");

                            return;
                        }
                        $this->currentAddress = $instruction->address;
                    } else {
                        // The address of this directive should be the current address.
                        $instruction->address = $this->currentAddress;
                    }

                    continue;
                }

                if($instruction->opcode->mnemonic === '.end') {
                    $instruction->address = $this->currentAddress;
                    $this->currentEndAddress= $this->currentAddress;
                    $this->debugLog(fn(): string => "Updating .end Segment:\n{$instruction}\n");

                    continue;
                }
            }

            if ($instruction->type === InstructionType::INSTRUCTION) {
                // Process an Instruction
                $instruction->address = $this->currentAddress;
                $this->debugLog(fn() => "Updating Instruction Address:\n{$instruction}\n");
                $this->currentAddress += $instruction->size;

                continue;
            }

            // Consider the case where the Data segment is automatically appended after the end of the code space.
            if ($instruction->type === InstructionType::DATA && ! $this->autoDataAddress) {
                $instruction->address = $this->currentDataAddress;
                if ($instruction->operands[0]->isDataLabel()) {
                    /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                    $instruction->operands[0]->value->value = $this->currentDataAddress;
                    $instruction->operands[0]->value->state = LabelState::Resolved;
                    $this->debugLog(fn(): string => 'Setting DATA Address to: 0x' . \dechex($this->currentDataAddress) . "\n");
                    $this->updateLabel($instruction->operands[0]->value);
                }

                $this->currentDataAddress += $instruction->size;

                continue;
            }
        }

        if (! $this->autoDataAddress) return;

        $this->currentDataAddress = $this->currentEndAddress;

        foreach($this->parseResults->instructions as $index => $instruction ) {
            $this->currentInstruction = $index;

            // Consider the case where the Data segment is automatically appended after the end of the code space.
            if ($instruction->type !== InstructionType::DATA) continue;

            $instruction->address = $this->currentDataAddress;
            if ($instruction->operands[0]->isDataLabel()) {
                /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
                $instruction->operands[0]->value->value = $this->currentDataAddress;
                $this->debugLog(fn(): string => 'Setting DATA Address to: 0x' . \dechex($this->currentDataAddress) . "\n");
                $this->updateLabel($instruction->operands[0]->value);
            }

            $this->currentDataAddress += $instruction->size;
        }
    }

    private function updateLabel(Label $label): void
    {
        if ($this->labelHandler->setValueForLabel($label)) {
            $this->debugLog(fn(): string => "Updating Label {$label->name} with value 0x".dechex($label->value)."\n");

            return;
        }

        $this->debugLog(fn(): string => "Unable to update Label {$label->name} with value 0x".dechex($label->value)."\n");
    }
}