<?php

declare(strict_types=1);

namespace App\Assembler\Types;

use App\Assembler\Types\Directive;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HandlesDirective
{
    public function __construct(public Directive $directive)
    {
    }
}
