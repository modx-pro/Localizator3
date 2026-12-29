<?php

namespace localizator3\MFilter;

use MFilter\Handlers\FilterTypes\NumberFilterType;
use MODX\Revolution\modResource;

/**
 * Числовой диапазон. Без флага localizator работает штатный тип.
 * С флагом границы читаются так же, как getLocalizedField.
 */
class LocalizatorNumberFilterType extends NumberFilterType
{
    use FilterContextIds;

    private LocalizedColumns $columns;

    public function __construct(\modX $modx, $mfilter, ?LocalizedColumns $columns = null)
    {
        parent::__construct($modx, $mfilter);
        $this->columns = $columns ?? new LocalizedColumns($modx);
    }

    public function buildQuery($query, string $filterKey, array $values, array $config)
    {
        if (!$this->usesLocalization($config)) {
            return parent::buildQuery($query, $filterKey, $values, $config);
        }

        $lang = $this->columns->languageKey();
        if ($lang === '' || $this->columns->readsOriginal($lang, $config)) {
            return parent::buildQuery($query, $filterKey, $values, $config);
        }

        $expr = $this->columns->numericExpression($query, $filterKey, $lang, $config);
        if ($expr === null) {
            return $query;
        }

        if (count($values) === 2) {
            $min = (float) $values[0];
            $max = (float) $values[1];
            if ($min > 0 && is_finite($min)) {
                $query->where("{$expr} >= {$min}");
            }
            if ($max > 0 && is_finite($max) && $max < PHP_INT_MAX) {
                $query->where("{$expr} <= {$max}");
            }
        } elseif (count($values) === 1) {
            $single = (float) $values[0];
            if (!is_finite($single)) {
                $query->where(['modResource.id' => 0]);

                return $query;
            }
            $query->where("{$expr} = {$single}");
        }

        return $query;
    }

    public function getValues(string $filterKey, array $config, array $context = []): array
    {
        if (!$this->usesLocalization($config)) {
            return parent::getValues($filterKey, $config, $context);
        }

        $lang = $this->columns->languageKey();
        if ($lang === '' || $this->columns->readsOriginal($lang, $config)) {
            return parent::getValues($filterKey, $config, $context);
        }

        $range = $this->rangeForIds($filterKey, $lang, $config, $this->contextIds($context));
        $selected = $context['selected'][$filterKey] ?? [];
        if (count($selected) === 2) {
            $range['selected_min'] = (float) $selected[0];
            $range['selected_max'] = (float) $selected[1];
        }

        return $range;
    }

    public function getSuggestions(string $filterKey, array $config, array $context = []): array
    {
        if (!$this->usesLocalization($config)) {
            return parent::getSuggestions($filterKey, $config, $context);
        }

        $lang = $this->columns->languageKey();
        if ($lang === '' || $this->columns->readsOriginal($lang, $config)) {
            return parent::getSuggestions($filterKey, $config, $context);
        }

        $fullContext = $context;
        unset($fullContext['filtered_ids']);
        $full = $this->getValues($filterKey, $config, $fullContext);
        $filtered = $context['filtered_ids'] ?? [];
        if (!$filtered) {
            $full['availableMin'] = $full['min'];
            $full['availableMax'] = $full['max'];

            return $full;
        }

        $narrow = $this->rangeForIds($filterKey, $lang, $config, array_map('intval', (array) $filtered));
        $full['availableMin'] = $narrow['min'];
        $full['availableMax'] = $narrow['max'];

        return $full;
    }

    private function usesLocalization(array $config): bool
    {
        if (empty($config['localizator'])) {
            return false;
        }

        return $this->columns->source($config) !== 'product';
    }

    /**
     * @param list<int> $ids
     * @return array{min: float, max: float, count: int, step: mixed, type: string}
     */
    private function rangeForIds(string $filterKey, string $lang, array $config, array $ids): array
    {
        $empty = [
            'min' => 0,
            'max' => 0,
            'count' => 0,
            'step' => $config['step'] ?? 1,
            'type' => 'range',
        ];
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return $empty;
        }

        $query = $this->modx->newQuery(modResource::class, ['id:IN' => $ids]);
        $expr = $this->columns->numericExpression($query, $filterKey, $lang, $config);
        if ($expr === null) {
            return $empty;
        }

        $query->select([
            "MIN({$expr}) AS min_value",
            "MAX({$expr}) AS max_value",
            "COUNT({$expr}) AS cnt",
        ]);
        $query->where("{$expr} IS NOT NULL");

        if ($query->prepare() && $query->stmt->execute()) {
            $row = $query->stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row && (int) $row['cnt'] > 0) {
                return [
                    'min' => (float) $row['min_value'],
                    'max' => (float) $row['max_value'],
                    'count' => (int) $row['cnt'],
                    'step' => $config['step'] ?? 1,
                    'type' => 'range',
                ];
            }
        }

        return $empty;
    }
}
