<?php

declare(strict_types=1);

namespace App\Interpreter\Types;

use Stringable;

class Node implements Stringable
{
    public function __toString(): string
    {
        return '';
    }
}
