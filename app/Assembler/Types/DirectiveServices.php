<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use App\Assembler\Contracts\DirectiveContext;
use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\Parsers\OperandParser;

final class DirectiveServices
{
    public function __construct(
        public LabelHandler $labelHandler,
        public OperandParser $operandParser,
        public DirectiveContext $context,
    ) {
    }
}