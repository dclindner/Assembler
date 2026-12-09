<?php

declare(strict_types=1);

use App\Assembler\Engine\Resolver;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;

/** @param class-string $class */
function createUninitializedObject(string $class): object
{
    return new ReflectionClass($class)->newInstanceWithoutConstructor();
}

function setProperty(object $object, string $property, mixed $value): void
{
    $reflection = new ReflectionClass($object);

    if (! $reflection->hasProperty($property)) {
        return;
    }

    $propertyReflection = $reflection->getProperty($property);
    $propertyReflection->setValue($object, $value);
}

function createEmptyParseResults(): AssemblerResults
{
    /** @var AssemblerResults $results */
    $results = createUninitializedObject(AssemblerResults::class);

    setProperty($results, 'labels', []);
    setProperty($results, 'data', []);
    setProperty($results, 'instructions', []);
    setProperty($results, 'errors', 0);
    setProperty($results, 'state', '');

    return $results;
}

function createTestConfig(
    bool $debug = false,
    bool $showResults = false,
): Config {
    /** @var Config $config */
    $config = createUninitializedObject(Config::class);

    setProperty($config, 'debug', $debug);
    setProperty($config, 'showResults', $showResults);

    return $config;
}

it('sets the parse state to Resolving during construction', function (): void {
    $results = createEmptyParseResults();
    $config = createTestConfig();

    new Resolver($results, $config);

    expect($results->state)->toBe('Resolving');
});

it('returns the same AssemblerResults instance after resolving', function (): void {
    $results = createEmptyParseResults();
    $config = createTestConfig();

    $resolver = new Resolver($results, $config);

    expect($resolver->resolve())->toBe($results);
});

it('does not add errors when resolving an empty result set', function (): void {
    $results = createEmptyParseResults();
    $config = createTestConfig();

    $resolver = new Resolver($results, $config);
    $resolver->resolve();

    expect($results->errors)->toBe(0);
});

it('does not write debug output when debugging is disabled', function (): void {
    $results = createEmptyParseResults();
    $config = createTestConfig(debug: false);

    $resolver = new Resolver($results, $config);

    ob_start();
    $resolver->resolve();
    $output = ob_get_clean();

    expect($output)->toBeEmpty();
});
