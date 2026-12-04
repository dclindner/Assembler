<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\DiscoverDirectives;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use InvalidArgumentException;

use function implode;

/**
 * Directive Dispatcher
 *
 * For a given set of tokens, the dispatcher determines the handler and dispatches
 * for execution.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DirectiveDispatcher
{
    /** @var array<string, DirectiveHandler> */
    private array $handlers;

    public function __construct(private readonly DirectiveServices $services) {
        $this->handlers = DiscoverDirectives::discover($services);
    }

    /** @param string[] $tokens */
    public function dispatch(array $tokens): DirectiveEffect
    {
        $directive = Directive::tryFrom($tokens[0]);

        if (! $directive) {
            $this->services->context->error("Unknown directive found: {$tokens[0]}\n");

            return DirectiveEffect::unchanged();
        }

        $this->services->context->debug(fn () => 'Directive found: '.implode(' ', $tokens)."\n");

        $tokens = array_slice($tokens, 1);

        $handler = $this->handlers[$directive->value] ?? null;

        if ($handler === null) {
            throw new InvalidArgumentException("Unsupported handler for directive: {$directive->value}\n");
        }

        return $handler->handle($directive, $tokens);
    }
}
