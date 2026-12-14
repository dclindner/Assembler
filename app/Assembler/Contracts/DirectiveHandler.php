<?php

declare(strict_types=1);

namespace App\Assembler\Contracts;

use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;

/**
 * Directive Handler Interface
 *
 * @copyright 2026 All Rights Reserved.
 */
interface DirectiveHandler
{
    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect;
}
