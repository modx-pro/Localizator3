<?php

namespace localizator3\MFilter;

use MFilter\Handlers\FilterTypes\ParentsFilterType;

/**
 * Тот же тип parents. Подпись раздела берётся из перевода, id остаётся.
 */
class LocalizedParentsFilterType extends ParentsFilterType
{
    public function getType(): string
    {
        return 'parents';
    }

    public function getValues(string $filterKey, array $config, array $context = []): array
    {
        return CategoryLabels::apply($this->modx, parent::getValues($filterKey, $config, $context));
    }

    public function formatValue($value, array $config = []): string
    {
        $original = parent::formatValue($value, $config);

        return CategoryLabels::label($this->modx, (int) $value, $original);
    }
}
