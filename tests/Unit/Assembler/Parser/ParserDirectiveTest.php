<?php

declare(strict_types=1);

test('Rejects a null directive.', function (): void {
    [$parser, $config] = setupParser();

    $result = $parser->parse('.');

    expect($result->instructions)->toHaveCount(0);
    expect($result->errors)->toEqual(1);
});
