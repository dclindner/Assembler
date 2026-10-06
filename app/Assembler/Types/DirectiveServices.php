<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use App\Assembler\Contracts\DirectiveContext;
use App\Assembler\Handlers\Parsers\OperandParser;
use App\Services\LabelService;

final class DirectiveServices
{
    public function __construct(
        public LabelService $labelHandler,
        public OperandParser $operandParser,
        public DirectiveContext $context,
    ) {
    }
}