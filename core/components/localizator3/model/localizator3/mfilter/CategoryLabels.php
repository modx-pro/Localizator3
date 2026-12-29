<?php

namespace localizator3\MFilter;

use localizator3\localizatorContent;

/**
 * Подписи разделов. Id в значении фильтра не меняется.
 */
class CategoryLabels
{
    /**
     * @param list<array<string, mixed>> $values
     * @return list<array<string, mixed>>
     */
    public static function apply(\modX $modx, array $values): array
    {
        if ($values === [] || self::readsOriginal($modx)) {
            return $values;
        }
        $ids = [];
        foreach ($values as $row) {
            $id = (int) ($row['value'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $titles = self::titles($modx, $ids);
        if ($titles === []) {
            return $values;
        }
        foreach ($values as $index => $row) {
            $id = (int) ($row['value'] ?? 0);
            if ($id > 0 && isset($titles[$id]) && $titles[$id] !== '') {
                $values[$index]['label'] = $titles[$id];
            }
        }

        return $values;
    }

    public static function label(\modX $modx, int $id, string $fallback): string
    {
        if ($id <= 0 || self::readsOriginal($modx)) {
            return $fallback;
        }
        $titles = self::titles($modx, [$id]);

        return ($titles[$id] ?? '') !== '' ? $titles[$id] : $fallback;
    }

    private static function readsOriginal(\modX $modx): bool
    {
        $columns = new LocalizedColumns($modx);
        $lang = $columns->languageKey();
        if ($lang === '') {
            return true;
        }

        return $columns->readsOriginal($lang, []);
    }

    /**
     * @param list<int> $ids
     * @return array<int, string>
     */
    private static function titles(\modX $modx, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $lang = (string) $modx->getOption('localizator3_key', null, '');
        if ($ids === [] || $lang === '') {
            return [];
        }
        $query = $modx->newQuery(localizatorContent::class);
        $query->select(['resource_id', 'pagetitle', 'menutitle']);
        $query->where([
            'resource_id:IN' => $ids,
            'key' => $lang,
            'active' => 1,
        ]);
        $titles = [];
        if ($query->prepare() && $query->stmt->execute()) {
            while ($row = $query->stmt->fetch(\PDO::FETCH_ASSOC)) {
                $title = trim((string) ($row['menutitle'] ?? ''));
                if ($title === '') {
                    $title = trim((string) ($row['pagetitle'] ?? ''));
                }
                if ($title !== '') {
                    $titles[(int) $row['resource_id']] = $title;
                }
            }
        }

        return $titles;
    }
}
