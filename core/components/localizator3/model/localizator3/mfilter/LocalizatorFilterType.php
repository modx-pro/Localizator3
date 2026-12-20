<?php

namespace localizator3\MFilter;

use MFilter\Handlers\FilterTypes\AbstractFilterType;
use MODX\Revolution\modResource;

/**
 * Список значений по переводу Localizator3.
 * Базовый язык при localizator3_default_from_resource берётся из документа.
 */
class LocalizatorFilterType extends AbstractFilterType
{
    use FilterContextIds;

    private LocalizedColumns $columns;

    public function __construct(\modX $modx, $mfilter, ?LocalizedColumns $columns = null)
    {
        parent::__construct($modx, $mfilter);
        $this->columns = $columns ?? new LocalizedColumns($modx);
    }

    public function getType(): string
    {
        return 'localizator';
    }

    public function buildQuery($query, string $filterKey, array $values, array $config)
    {
        $lang = $this->columns->languageKey();
        $values = array_values(array_filter(array_map('strval', (array) $values), 'strlen'));
        if ($lang === '' || !$values || $this->columns->source($config) === 'product') {
            return $query;
        }

        $column = $this->columns->textColumn($query, $filterKey, $lang, $config);
        if ($column === null) {
            return $query;
        }

        $quoted = implode(',', array_map(fn ($value) => $this->modx->quote($value), $values));
        $original = $this->columns->originalTextColumn($query, $filterKey, $config);
        if ($original !== null && $original !== $column) {
            $query->where("({$column} IN ({$quoted}) OR {$original} IN ({$quoted}))");
        } else {
            $query->where("{$column} IN ({$quoted})");
        }

        return $query;
    }

    public function getValues(string $filterKey, array $config, array $context = []): array
    {
        $lang = $this->columns->languageKey();
        if ($lang === '' || $this->columns->source($config) === 'product') {
            return [];
        }

        $ids = $this->contextIds($context);
        if (!$ids) {
            return [];
        }

        $query = $this->modx->newQuery(modResource::class, ['id:IN' => $ids]);
        $column = $this->columns->textColumn($query, $filterKey, $lang, $config);
        if ($column === null) {
            return [];
        }

        $original = $this->columns->originalTextColumn($query, $filterKey, $config);
        $select = ["{$column} AS val", 'COUNT(modResource.id) AS cnt'];
        if ($original !== null) {
            $select[] = "{$original} AS orig";
        }
        $query->select($select);
        $query->where("{$column} IS NOT NULL AND {$column} != ''");
        $query->groupby($column);
        if ($original !== null && $original !== $column) {
            $query->groupby($original);
        }

        $grouped = [];
        if ($query->prepare() && $query->stmt->execute()) {
            while ($row = $query->stmt->fetch(\PDO::FETCH_ASSOC)) {
                $value = (string) $row['val'];
                if (!isset($grouped[$value])) {
                    $grouped[$value] = [
                        'value' => $value,
                        'label' => $value,
                        'count' => 0,
                        'originals' => [],
                    ];
                }
                $grouped[$value]['count'] += (int) $row['cnt'];
                $orig = trim((string) ($row['orig'] ?? ''));
                if ($orig !== '') {
                    $grouped[$value]['originals'][$orig] = true;
                }
            }
        }

        $selected = array_map('strval', (array) ($context['selected'][$filterKey] ?? []));
        $slugManager = $this->mfilter->getSlugManager();
        $cultureKey = $this->modx->getOption('cultureKey', null, 'en');
        $slugManager->preloadForFilters([$filterKey], $cultureKey);
        $slugSource = $this->slugSource($config);

        $rows = [];
        foreach ($grouped as $item) {
            $rows[] = [
                'value' => $item['value'],
                'label' => $item['label'],
                'slug' => $slugManager->getOrCreate($filterKey, $item['value'], $slugSource, $cultureKey),
                'count' => $item['count'],
                'selected' => $this->isSelected($item['value'], array_keys($item['originals']), $selected),
            ];
        }
        usort($rows, static fn ($a, $b) => $b['count'] <=> $a['count']);

        return $rows;
    }

    /**
     * @param list<string> $originals
     * @param list<string> $selected
     */
    private function isSelected(string $value, array $originals, array $selected): bool
    {
        if ($selected === []) {
            return false;
        }
        if (in_array($value, $selected, true)) {
            return true;
        }
        foreach ($originals as $original) {
            if (in_array($original, $selected, true)) {
                return true;
            }
        }

        return false;
    }

    private function slugSource(array $config): string
    {
        $source = $this->columns->source($config);

        return $source === 'field' ? 'resource' : $source;
    }
}
