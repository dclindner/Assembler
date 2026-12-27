<?php

declare(strict_types=1);

namespace App\Services;

use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use Exception;

use function preg_match;
use function preg_replace;

/**
 * Label Service
 *
 * Labels are managed as follows:
 * - A local label is any label that demarks a local code block or local jump
 *   point.  These labels are not dependent on the resolution of other labels.
 *   However, they must be resolved to an address, assigned by the resolver.
 * - All labels except Global Labels are considered local to the file they are
 *   defined in, and are stored in a multi-dimensional array with the following
 *   structure:
 *
 *   [LabelType] =>
 *       [scopeId] =>
 *            [labelName] => <Label>
 *
 * - Global labels are stored with a scopeId of 0, and are accessible from any
 *   file.  As such, scopeId of 0 means it's a global label.
 * - The localId of a global lable is set to the file id that the Global Label
 *   is defined in.
 * - For every Global label defined, there is a corresponding Local label with
 *   the same name.
 *   This local label has a localId and scopeId of the file in which the global
 *   was created.
 * - Specific global cases are defined below:
 *      1) When a Global Label is created by a .define directive, it will be
 *         handled as any other Global Label. A global and corresponding local
 *         label are created.
 *      2) For include files, when a .define directive is "imported" (where a
 *         .import directive is defined in the included file), then it checks,
 *         first, to see if a global label has already been created with the
 *         same name. If so, than rather than creating a local label as the
 *         anchor for the global, an Extern label is created instead with the
 *         same scopeId of the parent file that is importing it.  Imports are
 *         ideal for definition files, files that contain constants or other
 *         definitions that should have global scope.
 *      3) When a .define directive is encountered in a file through a .include
 *         directive, the Local label created will be scoped to the included
 *         file.
 * - Extern definitions (.extern) must be used in any file where there is a
 *   need to access a Global label that is defined in another file.
 * - Extern labels must be resolvable to a global label.
 * - When a Label is referenced (i.e., used in an instruction to reference a
 *   storage location), a Label Reference is created.
 * - Label References must be resolvable through either a local label in the
 *   same file (having the same scopeId) or through an Extern definition in the
 *   same file.
 * - A reference label is not resolveable to a Global label, directly.
 * - Local labels are stored with a scopeId of the file they are defined in,
 *   and are only accessible (i.e. in scope) from that file. As such, any label
 *   name only needs to be unique within the file it is defined in -- label
 *   names have local scope, only.
 * - Label references that are made to labels that are not defined in the
 *   current file, or through an Extern definition, will be marked as
 *   Unresolved. This includes forward references to labels that are defined
 *   later in the same file.
 * - Unresolved labels will/must be resolved during the second pass of the
 *   assembler.
 *
 * DEPENDENCY RESOLUTION
 * ---------------------
 * LOCAL LABELS - No Dependencies
 * GLOBAL LABELS --> Local Labels
 * EXTERN LABELS --> Global Labels
 * REFERENCES --> Local | Extern Labels
 *
 * Expressions may be used within a .define statement, and these must be
 * resolved prior to resolving the corresponding label.  This will cause
 * two overall passes for these dependent labels.  However, this is not
 * the responsibility of this service.
 *
 * Label scope resolution occurs as the second phase of assembly.
 *
 * @copyright 2026 All Rights Reserved.
 */
final class LabelService
{
    /** @var array<string,array<int,array<string,Label>>> */
    private array $labels;

    private int $contextId;

    /**
     * Constructor
     *
     * @param  array<string,array<int,array<string,Label>>>  $labelMap
     */
    public function __construct(array &$labelMap)
    {
        $this->labels = &$labelMap;
        $this->contextId = 0;
    }

    /**
     * Set Current Context Id, representing the local Id currently valid.
     */
    public function setContext(int $id): void
    {
        $this->contextId = $id;
    }

    /**
     * Validate Label String
     */
    public function validateLabelString(string $label): bool
    {
        return (bool) preg_match('/^[a-zA-Z_-][a-zA-Z0-9_-]*$/', $label);
    }

    /**
     * Parse a Label
     */
    public function parseLabel(string $label): ?string
    {
        $label = preg_replace('/:+$/', '', $label);

        if (empty($label)) {
            return null;
        }

        if (! $this->validateLabelString($label)) {
            return null;
        }

        return $label;
    }

    /**
     * Make Imported Label
     *
     * This function will create a new label for imported definitions.
     *
     * The global label is verified to exist first.  If it doesn't, a
     * new global label and the corresponding local label are created.  If it does exist, then
     * an external label is created instead.
     */
    public function makeImportedLabel(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        if (! $this->findLabelByName($name, LabelType::Global)) {
            return $this->makeGlobalLabelPair($name, $value, $state, $localId);
        }

        return $this->makeExternLabel($name, $localId);
    }

    /**
     * Make Global Label Pair
     *
     * This function will create a new global label, and returns its corresponding
     * local label.
     */
    public function makeGlobalLabelPair(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        $this->makeGlobalLabel($name, $value, $state, $localId);

        return $this->makeLocalLabel($name, $value, $state, $localId);
    }

    /**
     * Make Global Label
     *
     * This function will create a new global label, and return its corresponding
     * local label.
     */
    public function makeGlobalLabel(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Global, $state, 0, $localId);
    }

    /**
     * Make Local Label
     *
     * This function will create a new local label, residing in the current scopeId.
     */
    public function makeLocalLabel(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Local, $state, $localId, $localId);
    }

    /**
     * Make Unresolved Label
     *
     * This function will create a new unresolved label.
     */
    public function makeUnresolvedLabel(string $name, int $value, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Reference, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Extern Label
     *
     * This function will create a new extern label.
     */
    public function makeExternLabel(string $name, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, 0, LabelType::Extern, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Label Reference
     *
     * This function will create a new label reference.
     */
    public function makeLabelReference(string $name, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, 0, LabelType::Reference, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Label Reference with current Context Id
     */
    public function makeCurrentLabelReference(string $name): Label
    {
        if ($this->contextId === 0) {
            throw new Exception('Context Id === 0');
        }

        $label = $this->findLabelByName(
            $name,
            [LabelType::Local, LabelType::Extern],
            $this->contextId
        );

        if ($label !== null) {
            return $this->makeLabelReference($name, $this->contextId);
        }

        return $this->makeUnresolvedLabel(
            $name,
            0,
            $this->contextId
        );
    }

    /**
     * Find Label By String
     *
     * This function will find a label by its string value and type.
     *
     * @param  LabelType|LabelType[]  $type
     */
    public function findLabelByName(string $name, LabelType|array $type, int $scopeId = 0): ?Label
    {
        if (! is_array($type)) {
            return $this->labels[$type->value][$scopeId][$name] ?? null;
        }

        foreach ($type as $t) {
            if ($foundLabel = $this->findLabelByName($name, $t, $scopeId)) {
                return $foundLabel;
            }
        }

        return null;
    }

    /**
     * Set Value for Label
     *
     * This function will set the value for a given label.
     */
    public function setValueForLabel(Label $label): ?Label
    {
        if ($this->labels[LabelType::Local->value][$label->scopeId][$label->name] ?? null) {
            $this->labels[LabelType::Local->value][$label->scopeId][$label->name]->value = $label->value;

            return $label;
        }

        return null;
    }

    /**
     * Get Labels By Type
     *
     * This function will return all labels of a given type.
     *
     * @return array<Label>
     */
    public function getLabelsByType(LabelType $type): array
    {
        $flatArray = [];

        foreach ($this->labels[$type->value] ?? [] as $labels) {
            foreach ($labels as $label) {
                $flatArray[] = $label;
            }
        }

        return $flatArray;
    }

    /**
     * Update Label
     *
     * This function will update a label ($destLabel) with the values of another label ($srcLabel).
     */
    public function updateLabel(Label $destLabel, Label $srcLabel): ?Label
    {
        if ($this->labels[$destLabel->type->value][$destLabel->scopeId][$destLabel->name] ?? null) {
            $this->labels[$destLabel->type->value][$destLabel->scopeId][$destLabel->name]->value = $srcLabel->value;
            $this->labels[$destLabel->type->value][$destLabel->scopeId][$destLabel->name]->state = LabelState::Resolved;

            return $this->labels[$destLabel->type->value][$destLabel->scopeId][$destLabel->name];
        }

        return null;
    }

    /**
     * Is Global Label
     *
     * Returns true when a global label with the same name is present.
     */
    public function isGlobalLabel(string $name): bool
    {
        return isset($this->labels[LabelType::Global->value][0][$name]);
    }

    /**
     * Make New Label
     *
     * This function will create a new label if an existing label is not located.
     */
    private function makeNewLabel(string $name, int $value, LabelType $type, LabelState $state, int $scopeId = 1, int $localId = 1): Label
    {
        if ($foundLabel = $this->findLabelByName($name, $type, $scopeId)) {
            return $foundLabel;
        }
        
        $newLabel = new Label($name, $value, $type, $state, $scopeId, $localId);

        /**
         * ARRAY STRUCTURE
         * [type] =>
         *      [scopeId] =>
         *           [labelName] => Label
         */
        $this->labels[$type->value][$scopeId][$name] = $newLabel;

        return $newLabel;
    }
}
