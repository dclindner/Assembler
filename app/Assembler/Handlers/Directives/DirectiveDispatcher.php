<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use InvalidArgumentException;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

use function implode;

/**
 * Directive Dispatcher
 *
 * For a given set of tokens, the dispatcher determines the handler and dispatches
 * the execution.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DirectiveDispatcher
{
    /** @var array<string, DirectiveHandler> */
    private array $handlers;

    public function __construct(
        private readonly DirectiveServices $services
    ) {
        $this->handlers = $this->discoverHandlers();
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

    /** @return array<string, DirectiveHandler> */
    private function discoverHandlers(): array
    {
        $handlers = [];

        $candidateHandlers = glob(__DIR__.DIRECTORY_SEPARATOR.'*DirectiveHandler.php');

        if (! $candidateHandlers) {
            throw new LogicException('Unable to locate directive handlers.');
        }

        foreach ($candidateHandlers as $file) {
            $className = __NAMESPACE__.'\\'.basename($file, '.php');

            if (! class_exists($className)) {
                throw new LogicException("Unable to load directive handler: {$className}");
            }

            $reflection = new ReflectionClass($className);

            if (! $reflection->implementsInterface(DirectiveHandler::class)) {
                continue;
            }

            $attributes = $reflection->getAttributes(HandlesDirective::class);

            if ($attributes === []) {
                throw new LogicException("Directive handler {$className} is missing its HandlesDirective attribute.");
            }

            /** @var HandlesDirective $attribute */
            $attribute = $attributes[0]->newInstance();
            $directive = $attribute->directive;

            if (isset($handlers[$directive->value])) {
                throw new LogicException("Multiple handlers found for directive: {$directive->value}");
            }

            $constructor = $reflection->getConstructor();

            if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
                $handler = $reflection->newInstance();
            } else {
                $parameterType = $constructor->getParameters()[0]->getType();

                if (! $parameterType instanceof ReflectionNamedType || $parameterType->getName() !== DirectiveServices::class) {
                    throw new LogicException("Unsupported constructor for directive handler: {$className}");
                }

                $handler = $reflection->newInstance($this->services);
            }

            if (! $handler instanceof DirectiveHandler) {
                throw new LogicException("Invalid directive handler: {$className}");
            }

            $handlers[$directive->value] = $handler;
        }

        return $handlers;
    }
}
