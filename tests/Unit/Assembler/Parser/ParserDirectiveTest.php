<?php

declare(strict_types=1);

test('Rejects a null directive.', function (): void {
    [$parser, $config] = setupParser();

    ob_start();

    $result = $parser->parse('.');

    $output = ob_get_clean();

    expect($output)->toBe("ERROR: Line: 1: Unknown directive found: .\n");
    expect($result->instructions)->toHaveCount(0);
    expect($result->errors)->toEqual(1);
});
