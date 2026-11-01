<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

use Stringable;

class Number implements Stringable
{
    public function __construct(public int $value) {}

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
