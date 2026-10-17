<?php

declare(strict_types=1);

namespace App\Services;

use App\Assembler\Types\Label;
use App\Assembler\Types\LabelState;
use App\Assembler\Types\LabelType;
use Exception;

/**
 * LabelService
 *
 * Labels are managed as follows:
 * - All labels except Global Labels are considered local to the file they are defined in, and are stored in a multi-dimensional array with the following structure:
 *
 *   [LabelType] =>
 *       [scopeId] =>
 *            [labelName] => Label
 *
 * - Global labels are stored with a scopeId of 0, and are accessible from any
 *   file.  The localId is set to the file that the Global Label is defined in.
 * - For every Global label defined, there is a Local label with the same name,
 *   but with a localId and scopeId of the current file. Specific cases are defined below:
 *      1) When a Global Label is created by a .define directive,
 *         it will be handled as any other Global Label.
 *      2) When a .define directive is "imported" (by a .import directive), then
 *         it checks to see if a global label has already been created, and if so, 
 *         an Extern label is created (rather than a local Label) with the same
 *         scopeId of the file that is importing it.  Imports are ideal for
 *         definition files, files that contain standard constant definitions with
 *         global scope.
 *      3) When a .define directive is encountered in a file through a .include directive,
 *         the Local label created will be scoped to the included file.
 * - Extern definitions (.extern) must be used in any file where there is a need
 *   to access a Global label that is defined in another file.
 * - When a Label is referenced (i.e., used in an instruction to reference a
 *   storage location), a Label Reference is created.
 * - Label References must be resolvable through either a local label in the same
 *   file (scopeId) or through an Extern definition in the same file.
 * - A reference label is not resolveable to a Global label, directly.
 * - Local labels are stored with a scopeId of the file they are defined in,
 *   and are only accessible from that file. As such, any label name only needs
 *   to be unique within the file it is defined in -- label names have local scope,
 *   only.
 * - Label references that are made to labels that are not defined in the current
 *   file, or through an Extern definition, will be marked as Unresolved. This includes
 *   forward references to labels that are defined later in the same file.
 * - Unresolved labels will/must be resolved during the second pass of the assembler.
 * 
 * DEPENDENCY RESOLUTION
 * LOCAL LABELS - No Dependencies
 * GLOBAL LABELS - Local Labels
 * EXTERN LABELS - Global Labels
 * REFERENCES - Local | Extern Labels
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
final class LabelService
{
    /** @var array<string,array<int,array<string,Label>>>  */
    private array $labels;

    private int $contextId;

    /**
     * Constructor
     *
     * @param array<string,array<int,array<string,Label>>> $labelMap
     */
    public function __construct(array &$labelMap)
    {
        $this->labels =& $labelMap;
        $this->contextId = 0;
    }

    /**
     * Set Current Context Id, representing the local Id currently valid.
     *
     * @param integer $id
     * @return void
     */
    public function setContext(int $id): void
    {
        $this->contextId = $id;
    }

    /**
     * Validate Label String
     *
     * @param string $label
     * @return boolean
     */
    public function validateLabelString(string $label): bool
    {
        return (bool) \preg_match("/^[a-zA-Z_-][a-zA-Z0-9_-]*$/", $label);
    }

    /**
     * Parse a Label
     *
     * @param string $label
     * @return string|null
     */
    public function parseLabel(string $label): string|null
    {
        $label = \preg_replace('/:+$/', '', $label);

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
     *
     * @param string $name
     * @param integer $value
     * @param LabelState $state
     * @param integer $localId
     * @return Label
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
     *
     * @param string $name
     * @param integer $value
     * @param integer $localId
     * @return Label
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
     *
     * @param string $name
     * @param integer $value
     * @param integer $localId
     * @return Label
     */
    public function makeGlobalLabel(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Global, $state, 0, $localId);
    }

    /**
     * Make Local Label
     * 
     * This function will create a new local label, residing in the current scopeId.
     *
     * @param string $name
     * @param integer $value
     * @param integer $localId
     * @return Label
     */
    public function makeLocalLabel(string $name, int $value, LabelState $state, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Local, $state, $localId, $localId);
    }

    /**
     * Make Unresolved Label
     * 
     * This function will create a new unresolved label.
     *
     * @param string $name
     * @param integer $value
     * @param integer $localId
     * @return Label
     */
    public function makeUnresolvedLabel(string $name, int $value, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, $value, LabelType::Reference, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Extern Label
     * 
     * This function will create a new extern label.
     *
     * @param string $name
     * @param integer $localId
     * @return Label
     */
    public function makeExternLabel(string $name, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, 0, LabelType::Extern, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Label Reference
     * 
     * This function will create a new label reference.
     *
     * @param string $name
     * @param integer $localId
     * @return Label
     */
    public function makeLabelReference(string $name, int $localId = 1): Label
    {
        return $this->makeNewLabel($name, 0, LabelType::Reference, LabelState::Unresolved, $localId, $localId);
    }

    /**
     * Make Label Reference with current Context Id
     *
     * @param string $name
     * @return Label
     */
    public function makeCurrentLabelReference(string $name): Label
    {

        if ($this->contextId === 0) {
            throw new Exception("Context Id === 0");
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
     * Make New Label
     * This function will create a new label.
     *
     * @param string $name
     * @param integer $value
     * @param LabelType $type
     * @param integer $scopeId
     * @param integer $localId
     * @return Label
     */
    private function makeNewLabel(string $name, int $value, LabelType $type, LabelState $state, int $scopeId = 1, int $localId = 1): Label
    {
        if ($foundLabel = $this->findLabelByName($name, $type, $scopeId)) {
            return $foundLabel;
        }

        /**
         * ARRAY STRUCTURE
         * [type] =>
         *      [scopeId] =>
         *           [labelName] => Label
         */

        $newLabel = new Label($name, $value, $type, $state, $scopeId, $localId);

        $this->labels[$type->value][$scopeId][$name] = $newLabel;

        return $newLabel;
    }

    /**
     * Find Label By String
     * This function will find a label by its string value and type.
     *
     * @param string $name
     * @param LabelType|LabelType[] $type
     * @param integer $scopeId
     * @return Label|null
     */
    public function findLabelByName(string $name, LabelType|array $type, int $scopeId = 0): ?Label
    {
        if (is_array($type)) {
            foreach ($type as $t) {
                if ($foundLabel = $this->findLabelByName($name, $t, $scopeId)) {
                    return $foundLabel;
                }
            }
        } else {
            return $this->labels[$type->value][$scopeId][$name] ?? null;
        }

        return null;
    }

    /**
     * Set Value for Label
     * This function will set the value for a given label.
     *
     * @param Label $label
     * @return Label|null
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
     * This function will return all labels of a given type.
     *
     * @param LabelType $type
     * @return array<Label>
     */
    public function getLabelsByType(LabelType $type): array
    {
        $flatArray = [];
        foreach ($this->labels[$type->value] ?? [] as $scopeId => $labels) {
            foreach ($labels as $label) {
                $flatArray[] = $label;
            }
        }

        return $flatArray;
    }

    /**
     * Update Label
     * This function will update a label ($destLabel) with the values of another label ($srcLabel).
     *
     * @param Label $destLabel
     * @param Label $srcLabel
     * @return Label|null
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
     * Returns true when a global label with the same name is present.
     *
     * @param string $name
     * @return boolean
     */
    public function isGlobalLabel(string $name): bool
    {
        return isset($this->labels[LabelType::Global->value][0][$name]);
    }
}