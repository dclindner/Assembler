<?php

declare(strict_types=1);

namespace App\Assembler\Engine;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Handlers\Resolution\AddressResolver;
use App\Assembler\Handlers\Resolution\ExpressionResolver;
use App\Assembler\Handlers\Resolution\LabelResolver;
use App\Assembler\Types\Config;
use App\Assembler\Types\ParseResults;
use Closure;

/**
 * Resolver Class
 * 
 * This class is responsible for the resolution of addressing each instruction, directives and, in particular, labels.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class Resolver
{
    private int $currentInstruction;

    private bool $includeLine;

    private AddressResolver $addressResolver;
    
    private ExpressionResolver $expressionResolver;
    
    private LabelHandler $labelHandler;
    
    private LabelResolver $labelResolver;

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

        $this->expressionResolver = new ExpressionResolver(
            $this->labelHandler,
            $this->debugLogAt(...),
        );

        $this->labelResolver = new LabelResolver(
            $this->labelHandler,
            $this->debugLog(...),
            $this->errorLog(...),
        );
    }

    /**
     * Resolver
     * 
     * This function is responsible for the orchestration of the address resolution process.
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

        if ($this->config->showResults) {
            echo $this->parseResults;
            echo "\n";
        }

        return $this->parseResults;
    }

    /**
     * Debug Log At
     * Includes an index to the current instruction.
     *
     * @param integer $index
     * @param Closure $provider
     */
    private function debugLogAt(int $index, Closure $provider): void
    {
        $this->currentInstruction = $index;
        $this->debugLog($provider);
    }

    /**
     * Error Log At
     * Includes an index to the current instruction.
     *
     * @param integer $index
     * @param string $message
     */
    private function errorLogAt(int $index, string $message): void
    {
        $this->currentInstruction = $index;
        $this->errorLog($message);
    }

    /**
     * Debug Log
     *
     * @param Closure(): string $provider
     */
    private function debugLog(Closure $provider): void
    {
        if ($this->config->debug) {
            $line = $this->includeLine ? ('Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ') : "";
            echo 'DEBUG: Resolver: ' . $line . $provider();
        }
    }

    /**
     * Error Log
     *
     * @param string $message
     */
    private function errorLog(string $message): void
    {
        $this->parseResults->errors++;
        echo 'ERROR: Line: ' . $this->parseResults->instructions[$this->currentInstruction]->line . ': ' . $message;
    }
}