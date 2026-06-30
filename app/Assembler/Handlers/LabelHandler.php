<?php

namespace App\Assembler\Handlers;

use App\Assembler\Types\Label;
use App\Assembler\Types\LabelType;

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
        return $this->makeNewLabel($label, 0, LabelType::Global);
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
        return $this->makeNewLabel($label, 0, LabelType::External);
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
    public function findLabelByString(string $label, ?LabelType $type = null): ?Label
    {
        return array_find($this->labels,
            function ($item) use ($label, $type) {
                if ($type) {
                    return $item->value === $label && $item->type === $type;
                }

                return $item->value === $label;
            }
        );
    }


}