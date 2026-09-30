<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Handlers\Encoding\DataEncoder;
use App\Assembler\Handlers\Encoding\InstructionEncoder;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\Config;
use App\Assembler\Types\ParseResults;
use Closure;

/**
 * Encoder Class
 * 
 * This class is responsible for encoding the resultant instructions with their machine code
 * equivalents.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Encoder
{
    public const MODE = 14;
    public const OPCODE = 8;
    public const SMODE = 4;
    public const DMODE = 0;

    public const MODE_IMPLIED = 0b00;
    public const MODE_REGISTER2REGISTER = 0b00;
    public const MODE_IMMEDIATE = 0b01;
    public const MODE_REGISTERINDIRECT = 0b10;
    public const MODE_MEMORYDIRECT = 0b11;
    
    private int $currentInstruction = 0;

    private DataEncoder $dataEncoder;

    private LabelHandler $label_handler;

    private InstructionEncoder $instructionEncoder;

    public function __construct(
        private ParseResults $parseResults,
        private Config $config,
        ?DataEncoder $dataEncoder = null,
        ?InstructionEncoder $instructionEncoder = null
    )
    {
        $this->parseResults->state = "Encoding";

        $this->label_handler = new LabelHandler(
            $this->parseResults->labels
        );

        $this->dataEncoder = $dataEncoder ?? new DataEncoder(
            $this->label_handler,
        );

        $this->instructionEncoder = $instructionEncoder ?? new InstructionEncoder(
            $this->label_handler,
        );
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
        foreach ($this->parseResults->instructions as $index => $instruction) {
            $this->currentInstruction = $index;

            if ($instruction->isInstruction()) {
                $instruction->encoding = $this->instructionEncoder->encode($instruction);
                $this->debugLog(fn(): string => "Encoded Instruction: \n{$instruction}\n");
            }
        }

        foreach($this->parseResults->data as $index => $data) {
            if ($data->isData()) {
                $data->encoding = $this->dataEncoder->encode($data);
                $this->debugLog(fn(): string => "Encoded Data: \n{$data}\n");
            }

        }

        return $this->parseResults;
    }
}