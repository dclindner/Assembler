<?php

namespace App\Assembler\Handlers;

use App\Assembler\Types\Label;
use App\Assembler\Types\LabelType;

/**
 * LabelHandler
 *
 * @author Douglas C. Lindner <13243373+dclindner@users.noreply.github.com>
 * @copyright 2026 All Rights Reserved.>
 */
class LabelHandler
{
    /** @var array{
     *     LabelType : array{
     *         int : array{
     *             string : Label
     *         }
     *     },
     *  }
     */
    private array $labels;

    public function __construct(array &$labelMap)
    {
        $this->labels =& $labelMap;
    }

    /**
     * validateLabelString
     *
     * @param string $label
     * @return boolean
     */
    public function validateLabelString(string $label): bool
    {
        return \preg_match("/^[a-zA-Z0-9_-]+$/", $label);
    }

    /**
     * Make Global Label
     * This function will create a new global label, residing in includeId of 0.
     *
     * @param string $label
     * @param integer $address
     * @return Label
     */
    public function makeGlobalLabel(string $label, int $address): Label
    {
        return $this->makeNewLabel($label, $address, LabelType::Global);
    }

    /**
     * Make Local Label
     * This function will create a new local label, residing in the current includeId.
     *
     * @param string $label
     * @param integer $address
     * @return Label
     */
    public function makeLocalLabel(string $label, int $address, int $includeId = 0): Label
    {
        return $this->makeNewLabel($label, $address, LabelType::Local, $includeId);
    }

    /**
     * Make Unresolved Label
     * This function will create a new unresolved label.
     *
     * @param string $label
     * @param integer $address
     * @return Label
     */
    public function makeUnresolvedLabel(string $label, int $address, int $includeId = 0): Label
    {
        return $this->makeNewLabel($label, $address, LabelType::Unresolved, $includeId);
    }

    /**
     * Make Extern Label
     * This function will create a new extern label.
     *
     * @param string $label
     * @return Label
     */
    public function makeExternLabel(string $label, int $includeId = 0): Label
    {
        return $this->makeNewLabel($label, 0, LabelType::Extern, $includeId);
    }

    /**
     * Make Label Reference
     * This function will create a new label reference.
     *
     * @param string $label
     * @return Label
     */
    public function makeLabelReference(string $label, int $includeId = 0): Label
    {
        return $this->makeNewLabel($label, 0, LabelType::Reference, $includeId);
    }

    /**
     * Make New Label
     * This function will create a new label.
     *
     * @param string $label
     * @param integer $address
     * @param LabelType $type
     * @return Label
     */
    private function makeNewLabel(string $label, int $address, LabelType $type, int $includeId = 0): Label
    {
        if ($foundLabel = $this->findLabelByString($label, $type, $includeId)) {
            return $foundLabel;
        }

        /**
         * ARRAY STRUCTURE
         * [type] => 
         *      [includeId] =>
         *                  [labelName] => Label
         */

        $newLabel = new Label($label, $address, $type, $includeId);

        $this->labels[$type->value][$includeId][$label] = $newLabel;

        return $newLabel;
    }

    /**
     * Find Label By String
     * This function will find a label by its string value and type.
     *
     * @param string $label
     * @param LabelType|null $type
     * @return Label|null
     */
    public function findLabelByString(string $label, LabelType|array|null $type, int $includeId = 0): ?Label
    {
        if (is_array($type)) {
            foreach ($type as $t) {
                if ($foundLabel = $this->findLabelByString($label, $t, $includeId)) {
                    return $foundLabel;
                }
            }
        } else {
            return $this->labels[$type->value][$includeId][$label] ?? null;
        }

        return null;
    }

    /**
     * Resolve Label
     * Given a Unresolved label, this function finds a local definition and updates it to a reference type. 
     *
     * @param Label $updatedLabel
     * @return Label|null
     */
    public function resolveLabel(Label $updatedLabel): ?Label
    {
        foreach ([LabelType::Extern, LabelType::Local] as $t) {
            // Check for a valid Local or Extern label already defined for this unresolved Label.
            if ($foundLabel = $this->labels[$t->value][$updatedLabel->includeId][$updatedLabel->value] ?? null) {
                // Remove the unresolved label from the list of labels, and update it to a reference type.
                unset($this->labels[$updatedLabel->type->value][$updatedLabel->includeId][$updatedLabel->value]);
                $updatedLabel->type = LabelType::Reference;
                $updatedLabel->address = $foundLabel->address;

                // Check for a valid Reference label already defined.  If it's not defined, add it to the list of Resolved labels.
                if (!isset($this->labels[$updatedLabel->type->value][$updatedLabel->includeId][$updatedLabel->value])) {
                    $this->labels[$updatedLabel->type->value][$updatedLabel->includeId][$updatedLabel->value] = $updatedLabel;
                }
                return $updatedLabel;
            }
        }

        return null;
    }

    /**
     * Set Address for Label
     * This function will set the address for a given label.
     *
     * @param Label $label
     * @return Label|null
     */
    public function setAddressForLabel(Label $label): ?Label
    {
        foreach ([LabelType::Extern, LabelType::Local] as $t) {
            if ($foundLabel = $this->labels[$t->value][$label->includeId][$label->value] ?? null) {
                $label->address = $foundLabel->address;
                return $label;
            }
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
        foreach ($this->labels[$type->value] ?? [] as $includeId => $labels) {
            foreach ($labels as $label) {
                $flatArray[] = $label;
            }
        }

        return $flatArray;
    }

    /**
     * Update Label
     * This function will update a label ($destLabel) with the values of a label ($srcLabel).
     *
     * @param Label $destLabel
     * @param Label $srcLabel
     * @return Label|null
     */
    public function updateLabel(Label $destLabel, Label $srcLabel): ?Label
    {
        if ($this->labels[$destLabel->type->value][$destLabel->includeId][$destLabel->value] ?? null) {
            $this->labels[$destLabel->type->value][$destLabel->includeId][$destLabel->value]->address = $srcLabel->address;
            return $this->labels[$destLabel->type->value][$destLabel->includeId][$destLabel->value];
        }

        return null;
    }
}