<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;

/**
 * Extern Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::EXTERNAL)]
final readonly class ExternDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services) {}

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $this->services->context->debug(fn () => 'Processing Tokens: '.implode('|', $tokens)."\n");

        if (empty($tokens)) {
            $this->services->context->error("The .external directive requires a directive and at least one operand.\n");

            return DirectiveEffect::unchanged();
        }

        foreach ($tokens as $token) {
            if ($token === ',') {
                continue;
            }

            $label = $this->services->labelService->parseLabel($token);

            if (! $label) {
                $this->services->context->error("The .extern directive contains an invalid definition ({$token[0]}).\n");

                return DirectiveEffect::unchanged();
            }

            // Should create an extern entry, that ultimately has to be resolved to a global label.
            $this->services->labelService->makeExternLabel($label, $this->services->context->currentLocalId());

        }

        return DirectiveEffect::code();
    }
}
