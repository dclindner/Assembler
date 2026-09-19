<?php

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\Resolution\AddressResolver;
use App\Assembler\Handlers\Resolution\ExpressionResolver;
use App\Assembler\Handlers\Resolution\LabelResolver;
use App\Assembler\Types\Config;
use App\Assembler\Types\Directive;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use App\Assembler\Types\ParseResults;
use App\Interpreter\Engine\Interpreter;
use Closure;

/**
 * Resolver Class
 * This class is responsible for the resolution of addressing each instruction, directives and, in particular, labels.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class Resolver
{
    private int $currentInstruction;

    private LabelHandler $labelHandler;

    private AddressResolver $addressResolver;

    private LabelResolver $labelResolver;

    private ExpressionResolver $expressionResolver;

    private bool $includeLine;

    public function __construct(private ParseResults $parseResults, private Config $config)
    {
        $this->currentInstruction = 0;
        $this->parseResults->state = "Resolving";
        $this->labelHandler = new LabelHandler($parseResults->labels);
        $this->includeLine = true;

        $this->addressResolver = new AddressResolver(
            $this->parseResults,
            $this->labelHandler,
            $this->debugLogAt(...),
            $this->errorLogAt(...),
        );

        $this->labelResolver = new LabelResolver(
            $this->labelHandler,
            $this->debugLog(...),
            $this->errorLog(...),
        );

        $this->expressionResolver = new ExpressionResolver(
            $this->labelHandler,
            $this->debugLogAt(...),
        );
    }

    /**
     * Resolver
     * This class is responsible for the orchestration of the address resolution process.
     * It resolves (Linking) addresses for each machine instruction, and resolve
     * labels to their source.
     *
     * @return ParseResults
     */
    public function resolve(): ParseResults
    {
        $this->addressResolver->resolve();

        $this->includeLine = false;

        $this->labelResolver->resolveGlobalLabels();
        $this->labelResolver->resolveExternReferences();
        $this->labelResolver->resolveLabelReferences();

        $this->expressionResolver->resolve($this->parseResults);

        // Now go back through unresolved labels and references.
        $this->labelResolver->resolveGlobalLabels();
        $this->labelResolver->resolveExternReferences();
        $this->labelResolver->resolveLabelReferences();

        if ($this->config->printResults) {
            echo $this->parseResults;
            echo "\n";
        }

        return $this->parseResults;
    }

    private function debugLogAt(int $index, Closure $provider): void
    {
        $this->currentInstruction = $index;
        $this->debugLog($provider);
    }

    private function errorLogAt(int $index, string $message): void
    {
        $this->currentInstruction = $index;
        $this->errorLog($message);
    }

    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     * @return void
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->config->debug) {
            $line = $this->includeLine ? ('Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ') : "";
            $message = $provider();
            echo 'DEBUG: Resolver: ' . $line . $message;
        }
    }

    private function errorLog(string $message): void
    {
        $this->parseResults->errors++;
        echo 'ERROR: Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ' . $message;
    }
}