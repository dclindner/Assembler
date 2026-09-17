<?php

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Contracts\InstructionHandler;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\RegisterGroupType;

final class GenericByteInstructionHandler implements InstructionHandler
{
    public function __construct(private InstructionServices $services)
    {
    }

    /**
     * Handle Generic Word Instructions Processing
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     */
    public function handle(OpCode $opcode, array $tokens): void
    {
        $handler = new GenericInstructionHandler($this->services);
        $handler->handle($opcode, $tokens, RegisterGroupType::BYTE);
    }
}