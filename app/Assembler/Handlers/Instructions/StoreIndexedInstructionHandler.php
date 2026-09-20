<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Instructions;

use App\Assembler\Contracts\InstructionHandler;
use App\Assembler\Types\CommaLocale;
use App\Assembler\Types\InstructionServices;
use App\Assembler\Types\OpCode;
use App\Assembler\Types\RegisterGroupType;

/**
 * Store Indexed Instruction Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class StoreIndexedInstructionHandler implements InstructionHandler
{
    public function __construct(private InstructionServices $services)
    {
    }

    /**
     * Handle Store Indexed Instruction Processing
     *
     * @param OpCode $opcode
     * @param string[] $tokens
     */
    public function handle(OpCode $opcode, array $tokens): void
    {
        $handler = new IndexedInstructionHandler($this->services);
        $handler->handle($opcode, $tokens, CommaLocale::INDEXED, RegisterGroupType::BYTEWORD);
    }
}