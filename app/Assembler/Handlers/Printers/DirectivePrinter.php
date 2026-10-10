<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Printers;

use App\Assembler\Types\Directive;
use App\Assembler\Types\Instruction;
use App\Services\LabelService;

/**
 * Directive Printer
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DirectivePrinter
{
    public function __construct(private LabelService $labelService)
    {
    }

    /**
     * Handle Printing of All General Directives.
     *
     * @param Instruction $instruction
     * @return void
     */
    public function handle(Instruction $instruction): void
    {
        if ($instruction->opcode === Directive::ORIGIN) {
            PrinterUtility::printAddress($instruction);
            echo '.origin ';
            
            if ($instruction->operands[0]->isNumber()) {
                echo PrinterUtility::printWord($instruction->operands[0]->value);
            }

            echo "\n";

            return;
        }

        if ($instruction->opcode === Directive::RODATA) {
            PrinterUtility::printAddress($instruction);
            echo ".rodata ";
            
            if (\count($instruction->operands) > 0 && $instruction->operands[0]->isNumber()) { 
                echo PrinterUtility::printWord($instruction->operands[0]->value);
             } else {
                echo 'auto';
            }

            echo "\n";

            return;
        }

        if($instruction->opcode === Directive::LABEL) {
            PrinterUtility::printAddress($instruction);
            if ($instruction->operands[0]->isLabel()) {
                $label = $instruction->operands[0]->value;
                echo $label->name . ($this->labelService->isGlobalLabel($label->name) ? "::  (Global Label)" : ":") . "\n";
            }

            return;
        }

        if($instruction->opcode === Directive::CODE) {
            PrinterUtility::printAddress($instruction);
            if (key_exists(0, $instruction->operands)) {
                echo ".code " . PrinterUtility::printWord($instruction->address) . "\n";
                return;
            }

            echo ".code\n";

            return;
        }

        if($instruction->opcode === Directive::END) {
            PrinterUtility::printAddress($instruction);
            echo ".end " . PrinterUtility::printWord($instruction->address) . "\n";

            return;
        }
    }
}