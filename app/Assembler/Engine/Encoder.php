<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Handlers\Encoders\DataEncoder;
use App\Assembler\Handlers\Encoders\InstructionEncoder;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;
use App\Services\LabelService;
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
    public const int MODE = 14;

    public const int OPCODE = 8;

    public const int SMODE = 4;

    public const int DMODE = 0;

    public const int MODE_IMPLIED = 0b00;

    public const int MODE_REGISTER2REGISTER = 0b00;

    public const int MODE_IMMEDIATE = 0b01;

    public const int MODE_REGISTERINDIRECT = 0b10;

    public const int MODE_MEMORYDIRECT = 0b11;

    private int $currentInstructionIndex = 0;

    private readonly DataEncoder $dataEncoder;

    private readonly LabelService $label_handler;

    private readonly InstructionEncoder $instructionEncoder;

    public function __construct(
        private readonly AssemblerResults $parseResults,
        private readonly Config $config,
        ?DataEncoder $dataEncoder = null,
        ?InstructionEncoder $instructionEncoder = null
    ) {
        $this->parseResults->state = 'Encoding';

        $this->label_handler = new LabelService(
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
     * Encode
     *
     * Builds the required opcodes given the parsed and resolved information
     * contained in the instruction and its operands.
     */
    public function encode(): AssemblerResults
    {
        foreach ($this->parseResults->instructions as $index => $instruction) {
            $this->currentInstructionIndex = $index;

            if ($instruction->isInstruction()) {
                $instruction->encoding = $this->instructionEncoder->encode($instruction);
                $this->debugLog(fn (): string => "Encoded Instruction: \n{$instruction}\n");
            }
        }

        foreach ($this->parseResults->data as $data) {
            if ($data->isData()) {
                $data->encoding = $this->dataEncoder->encode($data);
                $this->debugLog(fn (): string => "Encoded Data: \n{$data}\n");
            }

        }

        return $this->parseResults;
    }

    /**
     * Debug Log
     *
     * @param  Closure(): string  $provider
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->config->debug) {
            $message = $provider();
            echo 'DEBUG: Encoder: Line: '.$this->parseResults->instructions[$this->currentInstructionIndex]->line.': '.$message;
        }
    }
}
