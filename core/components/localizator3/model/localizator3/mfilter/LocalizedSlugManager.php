<?php

namespace localizator3\MFilter;

/**
 * Ярлык любого языка резолвится в значение текущего языка.
 * mFilter сравнивает это значение со списком строго, иначе чекбокс перевода пустой.
 */
class LocalizedSlugManager extends \MFilter\Services\Slug\SlugManager
{
    private LocalizedColumns $columns;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $configs = null;

    public function __construct(\modX $modx, $mfilter, ?LocalizedColumns $columns = null)
    {
        parent::__construct($modx, $mfilter);
        $this->columns = $columns ?? new LocalizedColumns($modx);
    }

    public function findValue(string $filterKey, string $slug, ?string $cultureKey = null): ?string
    {
        $value = parent::findValue($filterKey, $slug, $cultureKey);
        if ($value === null) {
            $value = $this->findAnyCulture($filterKey, $slug);
        }
        if ($value === null) {
            return null;
        }

        return $this->columns->translatedValue($filterKey, $value, $this->configFor($filterKey));
    }

    private function findAnyCulture(string $filterKey, string $slug): ?string
    {
        if (!class_exists(\MFilter\Model\MflSlug::class)) {
            return null;
        }
        $record = $this->modx->getObject(\MFilter\Model\MflSlug::class, [
            'filter_key' => $filterKey,
            'slug' => $slug,
            'active' => 1,
        ]);

        return $record ? (string) $record->get('value') : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function configFor(string $filterKey): array
    {
        if ($this->configs === null) {
            $this->configs = [];
            if (class_exists(\MFilter\Model\MflFilterSet::class)) {
                foreach ($this->modx->getCollection(\MFilter\Model\MflFilterSet::class) as $set) {
                    $filters = $set->get('filters');
                    if (is_string($filters)) {
                        $filters = json_decode($filters, true);
                    }
                    if (!is_array($filters)) {
                        continue;
                    }
                    foreach ($filters as $key => $config) {
                        if (is_string($key) && is_array($config) && !isset($this->configs[$key])) {
                            $this->configs[$key] = $config;
                        }
                    }
                }
            }
        }

        return $this->configs[$filterKey] ?? [
            'source' => 'tv',
            'field' => $filterKey,
        ];
    }
}
