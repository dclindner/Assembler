<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Directives;

use App\Assembler\Contracts\DirectiveHandler;
use App\Assembler\Factory\InstructionFactory;
use App\Assembler\Types\Directive;
use App\Assembler\Types\DirectiveEffect;
use App\Assembler\Types\DirectiveServices;
use App\Assembler\Types\HandlesDirective;
use App\Assembler\Types\Operand;
use App\Assembler\Types\OperandType;

use function in_array;
use function mb_strtolower;

/**
 * Section Directive Handler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
#[HandlesDirective(Directive::SECTION)]
final readonly class SectionDirectiveHandler implements DirectiveHandler
{
    public function __construct(private DirectiveServices $services) {}

    /** @param string[] $tokens */
    public function handle(Directive $directive, array $tokens): DirectiveEffect
    {
        $operandCount = count($tokens);

        if ($operandCount > 1) {
            $this->services->context->error(
                "The .section directive accepts only one section designation.\n"
            );

            return DirectiveEffect::unchanged();
        }

        $validSections = [
            mb_strtolower(Directive::BSS->value),
            mb_strtolower(Directive::RODATA->value),
        ];

        if ($operandCount === 1) {
            if (! in_array($tokens[0], $validSections)) {
                $this->services->context->error(
                    "Invalid section value for .section directive. {$tokens[0]}\n"
                );

                return DirectiveEffect::unchanged();
            }
        }

        $section = Directive::from($tokens[0]);

        $this->services->context->addInstruction(InstructionFactory::directive(
            $directive,
            [new Operand(OperandType::String, $tokens[0])],
            0,
            $this->services->context->currentRow()
        ));

        return DirectiveEffect::data($section);
    }
}
