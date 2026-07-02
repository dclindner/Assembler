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
    /** @var array<Label> */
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

        $newLabel = new Label($label, $address, $type, $includeId);

        $this->labels[] = $newLabel;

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
    public function findLabelByString(string $label, LabelType|array|null $type = null, int $includeId = 0): ?Label
    {
        return array_find($this->labels,
            function ($item) use ($label, $type, $includeId) {
                if (\is_array($type)) {
                    return $item->value === $label && in_array($item->type, $type) && $item->includeId === $includeId;
                } elseif ($type) {
                    return $item->value === $label && $item->type === $type && $item->includeId === $includeId;
                }

                return $item->value === $label && $item->includeId === $includeId;
            }
        );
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
        foreach($this->labels as $label) {
            if ($label->value === $updatedLabel->value && in_array($label->type, [LabelType::Extern, LabelType::Local]) && $label->includeId === $updatedLabel->includeId) {
                $updatedLabel->type = LabelType::Reference;
                $updatedLabel->address = $label->address;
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
        foreach($this->labels as $candidate) {
            if ($candidate->value === $label->value && in_array($candidate->type, [LabelType::Local, LabelType::Extern]) && $candidate->includeId === $label->includeId) {
                $label->address = $candidate->address;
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
        return \array_filter($this->labels,
            function ($item) use ($type) {
                return $item->type === $type;
            }
        );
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
        foreach($this->labels as $label) {
            if ($label->value === $destLabel->value && $label->type === $destLabel->type && $label->includeId === $destLabel->includeId) {
                $label->address = $srcLabel->address;
                return $label;
            }
        }

        return null;
    }
}