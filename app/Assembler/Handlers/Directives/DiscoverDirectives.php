<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Discover Directives
 *
 * Iterate through all "DirectiveHandler" files and construct a list of handlers.
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class DiscoverDirectives
{
    /** @return array<string, DirectiveHandler> */
    public static function discover(DirectiveServices $services): array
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

                $handler = $reflection->newInstance($services);
            }

            if (! $handler instanceof DirectiveHandler) {
                throw new LogicException("Invalid directive handler: {$className}");
            }

            $handlers[$directive->value] = $handler;
        }

        return $handlers;
    }
}
