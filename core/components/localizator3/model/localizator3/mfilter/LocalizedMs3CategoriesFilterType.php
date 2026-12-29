<?php

namespace localizator3\MFilter;

use MFilter\Handlers\FilterTypes\MS3CategoriesFilterType;

/**
 * Тот же тип ms3_categories. Подпись раздела берётся из перевода, id остаётся.
 */
class LocalizedMs3CategoriesFilterType extends MS3CategoriesFilterType
{
    public function getType(): string
    {
        return 'ms3_categories';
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
