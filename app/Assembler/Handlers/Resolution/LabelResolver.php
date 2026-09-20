<?php

declare(strict_types=1);

namespace App\Assembler\Handlers\Resolution;

use App\Assembler\Handlers\LabelHandler;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use Closure;

/**
 * Label Resolver
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.
 */
final class LabelResolver
{
    /**
     * @param Closure(Closure(): string): void $debugLog
     * @param Closure(string): void $errorLog
     */
    public function __construct(
        private LabelHandler $labelHandler,
        private Closure $debugLog,
        private Closure $errorLog,
    ) {
    }

    public function resolveGlobalLabels(): void
    {
        ($this->debugLog)(fn(): string => "Resolving Global Labels\n");

        $globals = $this->labelHandler->getLabelsByType(LabelType::Global);

        foreach ($globals as $global) {
            if ($global->state === LabelState::Resolved) {
                ($this->debugLog)(
                    fn(): string => "Global Label '{$global->name}' "
                        . "(Local Id: {$global->localId}) already has a value of 0x"
                        . dechex($global->value) . ".\n"
                );

                continue;
            }

            $candidate = $this->labelHandler->findLabelByString(
                $global->name,
                LabelType::Local,
                $global->localId
            );

            if ($candidate === null) {
                ($this->errorLog)(
                    "Unable to resolve Global Label '{$global->name}' "
                    . "(Local Id: {$global->localId}) to a Local Label.\n"
                );

                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                ($this->debugLog)(
                    fn(): string => "Unable to find a resolved Local Label "
                        . "'{$global->name}' (Local Id: {$global->localId}) "
                        . "for a Global Label.\n"
                );

                continue;
            }

            $this->labelHandler->updateLabel($global, $candidate);

            ($this->debugLog)(
                fn(): string => "Resolved Global Label '{$global->name}' "
                    . "(Local Id: {$global->localId}) to Local Label.\n"
            );
        }
    }

    public function resolveExternReferences(): void
    {
        ($this->debugLog)(
            fn(): string => "Resolving .extern References\n"
        );

        $externs = $this->labelHandler->getLabelsByType(LabelType::Extern);

        foreach ($externs as $extern) {
            if ($extern->state === LabelState::Resolved) {
                continue;
            }

            $candidate = $this->labelHandler->findLabelByString(
                $extern->name,
                LabelType::Global
            );

            if ($candidate === null) {
                ($this->errorLog)(
                    "Unable to resolve .extern label '{$extern->name}' "
                    . "(Local Id: {$extern->localId}) to a Global Label.\n"
                );

                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                ($this->debugLog)(
                    fn(): string => "Unable to find a resolved Global Label "
                        . "'{$extern->name}' (Local Id: {$extern->localId}) "
                        . "for Extern Label.\n"
                );

                continue;
            }

            $this->labelHandler->updateLabel($extern, $candidate);

            ($this->debugLog)(
                fn(): string => "Resolved .extern label '{$extern->name}' "
                    . "(Local Id: {$extern->localId}) to Global Label.\n"
            );
        }
    }

    public function resolveLabelReferences(): void
    {
        ($this->debugLog)(
            fn(): string => "Resolving Label Reference Addresses\n"
        );

        $references = $this->labelHandler->getLabelsByType(LabelType::Reference);

        foreach ($references as $reference) {
            if ($reference->state === LabelState::Resolved) {
                continue;
            }

            $candidate = $this->labelHandler->findLabelByString(
                $reference->name,
                [LabelType::Local, LabelType::Extern],
                $reference->scopeId
            );

            if ($candidate === null) {
                ($this->errorLog)(
                    "Unable to resolve a Label Reference '{$reference->name}' "
                    . "(Local Id: {$reference->localId}) to a Local Label.\n"
                );

                continue;
            }

            if ($candidate->state === LabelState::Unresolved) {
                ($this->debugLog)(
                    fn(): string => "Unable to find a resolved Local/Extern "
                        . "Label '{$reference->name}' "
                        . "(Local Id: {$reference->localId}) "
                        . "for Extern Label.\n"
                );

                continue;
            }

            $this->labelHandler->updateLabel($reference, $candidate);

            ($this->debugLog)(
                fn(): string => "Resolved Address for Label Reference "
                    . "'{$reference->name}' "
                    . "(Local Id: {$reference->localId}) "
                    . "to Local Label.\n"
            );
        }
    }
}