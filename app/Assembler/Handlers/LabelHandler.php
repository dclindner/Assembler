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
     * makeGlobalLabel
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
     * makeLocalLabel
     *
     * @param string $label
     * @param integer $address
     * @return Label
     */
    public function makeLocalLabel(string $label, int $address): Label
    {
        return $this->makeNewLabel($label, $address, LabelType::Local);
    }

    /**
     * makeExternLabel
     *
     * @param string $label
     * @return Label
     */
    public function makeExternLabel(string $label): Label
    {
        return $this->makeNewLabel($label, 0, LabelType::Extern);
    }

    /**
     * makeNewLabel
     *
     * @param string $label
     * @param integer $address
     * @param LabelType $type
     * @return Label
     */
    private function makeNewLabel(string $label, int $address, LabelType $type): Label
    {
        if ($foundLabel = $this->findLabelByString($label, $type)) {
            return $foundLabel;
        }

        $newLabel = new Label($label, $address, $type);

        $this->labels[] = $newLabel;

        return $newLabel;
    }

    /**
     * findLabelByString
     *
     * @param string $label
     * @param LabelType|null $type
     * @return Label|null
     */
    public function findLabelByString(string $label, LabelType|array|null $type = null): ?Label
    {
        return array_find($this->labels,
            function ($item) use ($label, $type) {
                if (\is_array($type)) {
                    return $item->value === $label && in_array($item->type, $type);
                } elseif ($type) {
                    return $item->value === $label && $item->type === $type;
                }

                return $item->value === $label;
            }
        );
    }

    /**
     * findResolvableLabelByString
     *
     * @param string $label
     * @return Label|null
     */
    public function findResolvableLableByString(string $label): ?Label
    {
        return $this->findLabelByString($label, [LabelType::Global, LabelType::Local]);
    }

    /**
     * setAddressForLabel
     *
     * @param string $value
     * @param integer $address
     * @return boolean
     */
    public function setAddressForLabel(string $value, int $address = 0): bool
    {
        foreach($this->labels as $label) {
            if ($label->value === $value && \in_array($label->type, [LabelType::Global, LabelType::Local])) {
                $label->address = $address;
                return true;
            }
        }

        return false;
    }

    /**
     * getLabelsByType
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
     * getLabelByAddress
     *
     * @param integer $address
     * @return string|null
     */
    public function getLabelByAddress(int $address): ?string
    {
        return array_find($this->labels,
            function ($item) use ($address) {
                return $item->value === $address && in_array($item->type, [LabelType::Global, LabelType::Local]);
            }
        );
    }
}