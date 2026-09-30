<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Resolution;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\InstructionType;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\ParseResults;
use Closure;

/**
 * Address Resolver
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class AddressResolver
{
    private int $currentAddress = 0x0000;
    private int $currentEndAddress = 0x0000;
    private int $currentDataAddress = 0x0000;
    private bool $autoDataAddress = false;

    /**
     * @param Closure(int, Closure): void $debugLog
     * @param Closure(int, string): void $errorLog
     */
    public function __construct(
        private ParseResults $parseResults,
        private LabelHandler $labelHandler,
        private Closure $debugLog,
        private Closure $errorLog,
    ) {
    }

    public function resolve(): void
    {
        ($this->debugLog)(
            0,
            fn(): string => "Filling in Addresses for Instructions and Directives\n"
        );

        $this->resolveInstructions();

        $this->resolveData();
    }

    private function resolveInstructions(): void
    {
        foreach ($this->parseResults->instructions as $index => $instruction) {
            if ($instruction->isDirective()) {
                if ($this->resolveOrigin($index, $instruction)) {
                    continue;
                }

                if ($this->resolveRodata($index, $instruction)) {
                    continue;
                }

                if ($this->resolveLabel($index, $instruction)) {
                    continue;
                }

                if ($this->resolveCode($index, $instruction)) {
                    continue;
                }

                if ($this->resolveEnd($index, $instruction)) {
                    continue;
                }
            }

            if ($instruction->isInstruction()) {
                $instruction->address = $this->currentAddress;

                ($this->debugLog)(
                    $index,
                    fn(): string => "Updating Instruction Address:\n{$instruction}\n"
                );

                $this->currentAddress += $instruction->size;
                continue;
            }
        }
    }

    private function resolveData(): void
    {
        foreach($this->parseResults->data as $index => $data) {
            if (! $this->autoDataAddress) {
                $this->assignDataAddress($index, $data);
            }
        }

        if ($this->autoDataAddress) {
            $this->resolveAutomaticDataAddresses();
        }

    }

    private function resolveOrigin(int $index, Instruction $instruction): bool
    {
        if ($instruction->opcode !== Directive::ORIGIN) {
            return false;
        }

        $operand = $instruction->operands[0] ?? null;

        if ($operand?->isImmediate() && $operand->isNumber()) {
            $origin = $operand->value;

            if ($this->currentAddress > $origin) {
                ($this->errorLog)(
                    $index,
                    '.origin directive is behind current address 0x'
                    . dechex($this->currentAddress) . ".\n"
                );

                return true;
            }

            $this->currentAddress = $origin;
            $instruction->address = $origin;

            ($this->debugLog)(
                $index,
                fn(): string => 'Setting ORIGIN Address to: 0x'
                    . dechex($origin) . "\n"
            );
        }

        return true;
    }

    private function resolveRodata(int $index, Instruction $instruction): bool
    {
        if ($instruction->opcode !== Directive::RODATA) {
            return false;
        }

        $dataAddress = $instruction->address;

        if ($dataAddress === null || $dataAddress === 0) {
            $dataAddress = 0;
            $this->autoDataAddress = true;
        }

        $this->currentDataAddress = $dataAddress;
        $instruction->address = $dataAddress;

        ($this->debugLog)(
            $index,
            fn(): string => 'Setting DATA Address to: 0x'
                . dechex($dataAddress) . "\n"
        );

        return true;
    }

    private function resolveLabel(int $index, Instruction $instruction): bool
    {
        if ($instruction->opcode !== Directive::LABEL) {
            return false;
        }

        $instruction->address = $this->currentAddress;

        ($this->debugLog)(
            $index,
            fn(): string => "Updating Instruction Address:\n{$instruction}\n"
        );

        $operand = $instruction->operands[0] ?? null;

        if ($operand?->isLabel()) {
            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
            $operand->value->value = $this->currentAddress;
            $operand->value->state = LabelState::Resolved;
            $this->updateLabel($index, $operand->value);
        }

        return true;
    }

    private function resolveCode(int $index, Instruction $instruction): bool
    {
        if ($instruction->opcode !== Directive::CODE) {
            return false;
        }

        if (array_key_exists(0, $instruction->operands)) {
            if ($instruction->address === null) {
                ($this->errorLog)(
                    $index,
                    ".code directive contains an invalid address.\n"
                );

                return true;
            }

            if ($this->currentAddress > $instruction->address) {
                ($this->errorLog)(
                    $index,
                    '.code directive is behind current address 0x'
                    . dechex($this->currentAddress) . ".\n"
                );

                return true;
            }

            $this->currentAddress = $instruction->address;

            ($this->debugLog)(
                $index,
                fn(): string => "Updating .code Segment:\n{$instruction}\n"
            );
        } else {
            $instruction->address = $this->currentAddress;
        }

        return true;
    }

    private function resolveEnd(int $index, Instruction $instruction): bool
    {
        if ($instruction->opcode !== Directive::END) {
            return false;
        }

        $instruction->address = $this->currentAddress;
        $this->currentEndAddress = $this->currentAddress;

        ($this->debugLog)(
            $index,
            fn(): string => "Updating .end Segment:\n{$instruction}\n"
        );

        return true;
    }

    private function assignDataAddress(int $index, Instruction $instruction): void
    {
        $instruction->address = $this->currentDataAddress;

        $operand = $instruction->operands[0] ?? null;

        if ($operand?->isDataLabel()) {
            /** @disregard P1056 Because PHPStan conditional types confuse the LSP */
            $operand->value->value = $this->currentDataAddress;
            $operand->value->state = LabelState::Resolved;

            ($this->debugLog)(
                $index,
                fn(): string => 'Setting DATA Address to: 0x'
                    . dechex($this->currentDataAddress) . "\n"
            );

            $this->updateLabel($index, $operand->value);
        }

        $this->currentDataAddress += $instruction->size;
    }

    private function resolveAutomaticDataAddresses(): void
    {
        $this->currentDataAddress = $this->currentEndAddress;

        foreach ($this->parseResults->data as $index => $data) {
            if ($data->type !== InstructionType::DATA) {
                continue;
            }

            $this->assignDataAddress($index, $data);
        }
    }

    private function updateLabel(int $index, Label $label): void
    {
        if ($this->labelHandler->setValueForLabel($label)) {
            ($this->debugLog)(
                $index,
                fn(): string => "Updating Label {$label->name} with value 0x"
                    . dechex($label->value) . "\n"
            );

            return;
        }

        ($this->debugLog)(
            $index,
            fn(): string => "Unable to update Label {$label->name} with value 0x"
                . dechex($label->value) . "\n"
        );
    }
}