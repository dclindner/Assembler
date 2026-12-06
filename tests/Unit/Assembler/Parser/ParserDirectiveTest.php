<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\Config;

test('Rejects a null directive.', function (): void {
    $config = new Config;
    $parser = new Parser($config);

    $result = $parser->parse('.');

    expect($result->instructions)->toHaveCount(0);
    expect($result->errors)->toEqual(1);
});
