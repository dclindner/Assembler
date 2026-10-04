<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Handlers\Directives\CodeDirectiveHandler;
use App\Assembler\Handlers\Directives\DefineDirectiveHandler;
use App\Assembler\Handlers\Directives\EndDirectiveHandler;
use App\Assembler\Handlers\Directives\ExternDirectiveHandler;
use App\Assembler\Handlers\Directives\ImportDirectiveHandler;
use App\Assembler\Handlers\Directives\IncludeBeginDirectiveHandler;
use App\Assembler\Handlers\Directives\IncludeDirectiveHandler;
use App\Assembler\Handlers\Directives\IncludeEndDirectiveHandler;
use App\Assembler\Handlers\Directives\OriginDirectiveHandler;
use App\Assembler\Handlers\Directives\RoDataDirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;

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
        private DirectiveServices $services
    )
    {
        $this->handlers = [
            Directive::BSS->value => new BssDirectiveHandler($services),
            Directive::CODE->value => new CodeDirectiveHandler($services),
            Directive::DEFINE->value => new DefineDirectiveHandler($services),
            Directive::END->value => new EndDirectiveHandler($services),
            Directive::EXTERNAL->value => new ExternDirectiveHandler($services),
            Directive::GLOBAL->value => new GlobalDirectiveHandler($services),
            Directive::IMPORT->value => new ImportDirectiveHandler($services),
            Directive::INCLUDE->value => new IncludeDirectiveHandler(),
            Directive::INCLUDE_BEGIN->value => new IncludeBeginDirectiveHandler(),
            Directive::INCLUDE_END->value => new IncludeEndDirectiveHandler($services),
            Directive::ORIGIN->value => new OriginDirectiveHandler($services),
            Directive::RODATA->value => new RoDataDirectiveHandler($services),
            Directive::SECTION->value => new SectionDirectiveHandler($services),
        ];
    }

    /** @param string[] $tokens */
    public function dispatch(array $tokens): DirectiveEffect
    {
        $directive = Directive::tryFrom($tokens[0]);

        if (!$directive) {
            $this->services->context->error("Unknown directive found: {$tokens[0]}\n");
            return DirectiveEffect::unchanged();
        }

        $this->services->context->debug(fn() => "Directive found: " . \implode(" ", $tokens) . "\n");

        $tokens = array_slice($tokens, 1);

        $handler = $this->handlers[$directive->value] ?? null;

        if ($handler === null) {
            throw new \InvalidArgumentException("Unsupported handler for directive: {$directive->value}\n");
        }

        return $handler->handle($directive, $tokens);
    }
}