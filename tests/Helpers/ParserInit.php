<?php

declare(strict_types=1);

use App\Assembler\Engine\Parser;
use App\Assembler\Types\AssemblerResults;
use App\Assembler\Types\Config;

/** @return array{Parser, Config} */
function setupParser(): array
{
    $config = new Config;

    $results = new AssemblerResults;
    $results->state = 'Init';
    $results->inputFile = $config->inputFile;
    $results->outputFileName = $config->outputFileName;
    $results->workingDirectory = $config->workingDirectory;

    // Set-up the first two import spaces.
    $results->imports[0] = '<Reserved> - Global Scope';
    $results->imports[1] = $config->inputFile;

    $parser = new Parser($results, $config);

    return [$parser, $config];
}
