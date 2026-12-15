<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Handlers\Printers\DataPrinter;
use App\Assembler\Handlers\Printers\DirectivePrinter;
use App\Assembler\Handlers\Printers\InstructionPrinter;
use App\Assembler\Handlers\Printers\SourceLocationResolver;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;
use App\Assembler\Types\Instruction;
use App\Assembler\Types\Label;
use App\Assembler\Types\LabelType;
use App\Services\LabelService;
use PHPUnit\TextUI\Configuration\Source;

use function ob_get_clean;
use function ob_start;

/**
 * Printer Class
 *
 * This class will printout the resolved and encoded instructions and
 * store results to a *.lst file.
 *
 * @copyright 2026 All Rights Reserved.>
 */
final readonly class Printer
{
    private DirectivePrinter $directivePrinter;

    private SourceLocationResolver $sourceLocationResolver;

    public function __construct(private AssemblerResults $results, private Config $config)
    {
        $this->results->state = 'Printing';

        $this->directivePrinter = new DirectivePrinter(new LabelService($this->results->labels));

        $this->sourceLocationResolver = new SourceLocationResolver($this->results->fileLineMap);
    }

    /**
     * Handle Printing of Assembled Code
     */
    public function print(): void
    {
        ob_start();

        $this->printMeta();

        $this->printInstructions();

        $this->printReadOnlyData();

        $this->printImportFiles();

        $this->printSymbolTable();

        $listing = ob_get_clean();

        // Save this listing to the output directory.
        file_put_contents($this->config->workingDirectory.DIRECTORY_SEPARATOR.$this->config->outputFileName.'.lst', $listing);
    }

    /**
     * Print Meta Header
     */
    private function printMeta(): void
    {
        echo ";------------------------------------------------------------------------------\n";
        echo "; Assembler Result Listing\n";
        echo '; File: '.$this->results->outputFileName.".asm\n";
        echo '; Date: '.date('F d, Y H:i:s')." UTC\n";
        echo ";------------------------------------------------------------------------------\n";
    }

    /**
     * Print Symbol Table List
     */
    private function printSymbolTable(): void
    {
        echo "\n;------------------------------------------------------------------------------\n";
        echo "; Symbol Table\n";
        echo ";------------------------------------------------------------------------------\n";

        $flatArray = [];
        foreach ($this->results->labels as $type => $scopeIdArray) {
            if ($type !== LabelType::Local->value && $type !== LabelType::Global->value) {
                continue;
            }

            foreach ($scopeIdArray as $labels) {
                foreach ($labels as $label) {
                    $flatArray[] = $label;
                }
            }
        }

        usort($flatArray, fn (Label $a, Label $b) => $a->name <=> $b->name);

        echo "; Name:                           Type:       Value:      Local Id:\n";
        echo ";------------------------------------------------------------------------------\n";

        foreach ($flatArray as $label) {
            echo sprintf('  %-32s%-12s%-12s%-2s', $label->name, $label->type->name, sprintf('0x%04x', $label->value), $label->localId)."\n";
        }

        echo ";------------------------------------------------------------------------------\n";
    }

    /**
     * Print Instructions and Directives.
     */
    private function printInstructions(): void
    {
        foreach ($this->results->instructions as $instruction) {
            if ($instruction->isDirective()) {
                $this->directivePrinter->handle($instruction);
            } elseif ($instruction->isInstruction()) {
                InstructionPrinter::handle($instruction);
                echo $this->printTag($instruction);
                echo "\n";
            }
        }
    }

    private function printTag(Instruction $instruction): string
    {
        $tag = $this->sourceLocationResolver->resolve($instruction->line);

        return '    ['.$tag[0].':'.$tag[1].']';
    }

    /**
     * Print RoData Section
     */
    private function printReadOnlyData(): void
    {
        echo "\n;------------------------------------------------------------------------------\n";
        echo "; .section .rodata\n";
        echo ";------------------------------------------------------------------------------\n";

        foreach ($this->results->data as $data) {
            if ($data->isData()) {
                DataPrinter::handle($data);
            }
        }
    }

    /**
     * Print Import File List
     */
    private function printImportFiles(): void
    {
        echo "\n;------------------------------------------------------------------------------\n";
        echo "; Import Files\n";
        echo ";------------------------------------------------------------------------------\n";

        foreach ($this->results->imports as $localId => $import) {
            echo '  '.$import.' (Local Id: '.$localId.")\n";
        }
    }
}
