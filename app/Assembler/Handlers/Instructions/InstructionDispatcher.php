<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Contracts\InstructionHandler;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;

/**
 * Instruction Dispatcher
 * 
 * For a given set of tokens, determine the handler for instruction parsing.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class InstructionDispatcher
{
    /** @var array<string, InstructionHandler> */
    private array $handlers;

    public function __construct(private InstructionServices $services)
    {
        $this->handlers = [
            'jmp' => new JumpInstructionHandler($services),
            'load' => new LoadInstructionHandler($services),
            'loadi' => new LoadIndexedInstructionHandler($services),
            'store' => new StoreInstructionHandler($services),
            'storei' => new StoreIndexedInstructionHandler($services),
            'generic-word' => new GenericWordInstructionHandler($services),
            'generic-byte' => new GenericByteInstructionHandler($services),
        ];
    }

    /**
     * Dispatch
     * Determine OpCode and its handler for parsing.
     *
     * @param string[] $tokens
     * @return void
     */
    public function dispatch(array $tokens): void
    {
        $opcode = OpCode::fromMnemonic($tokens[0]);

        if (! $opcode) {
            $this->services->context->error("Unknown instruction found: {$tokens[0]}\n");

            return;
        }
        
        $handler = $this->handlerFor($opcode);
        $handler->handle($opcode, $tokens);
    }

    /**
     * Determines the Handler For {Instruction}
     *
     * @param OpCode $opcode
     * @return InstructionHandler
     */
    private function handlerFor(OpCode $opcode): InstructionHandler
    {
        $mnemonic = strtolower($opcode->mnemonic);

        if (str_starts_with($mnemonic, 'j')) {
            if ($mnemonic !== "jsr") {
                
                return $this->handlers['jmp'];
            }
        }

        return match ($mnemonic) {
            'load' => $this->handlers['load'],
            'loadi' => $this->handlers['loadi'],
            'store' => $this->handlers['store'],
            'storei' => $this->handlers['storei'],
            'ldf', 'stf' => $this->handlers['generic-byte'],
            default => $this->handlers['generic-word'],
        };
    }
}