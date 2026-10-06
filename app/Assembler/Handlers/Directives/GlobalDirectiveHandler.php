<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;

/**
 * Global Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::GLOBAL)]
final class GlobalDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services)
    {
    }

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $this->services->context->debug(fn() => "Processing Tokens: " . implode("|", $tokens) . "\n");

        if (empty($tokens)) {
            $this->services->context->error("The .global directive requires at least one operand.\n");

            return DirectiveEffect::unchanged();
        }

        foreach($tokens as $token) {
            if ($token === ',') {
                continue;
            }
            
            $label = $this->services->labelService->parseLabel($token);

            if (! $label) {
                $this->services->context->error("The .global directive contains an invalid reference ({$token[0]}).\n");

                continue;
            }

            if ($this->services->labelService->findLabelByName($label, LabelType::Global)) {
                $this->services->context->error("Duplicate Global Label Found for label '{$label}'.\n");

                continue;
            }

            // Should create an global entry, that ultimately has to be resolved to a local label.
            $this->services->labelService->makeGlobalLabel($label, 0, LabelState::Unresolved, $this->services->context->currentLocalId());
        }
        
        return DirectiveEffect::code();
    }
}