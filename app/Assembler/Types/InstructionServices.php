<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use App\Assembler\Contracts\InstructionContext;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\Parsers\OperandParser;

final class InstructionServices
{
    public function __construct(
        public LabelHandler $labelHandler,
        public OperandParser $operandParser,
        public InstructionContext $context,
    ) {
    }
}