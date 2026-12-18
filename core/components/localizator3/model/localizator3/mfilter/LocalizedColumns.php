<?php

namespace localizator3\MFilter;

use MODX\Revolution\modTemplateVar;
use MODX\Revolution\modTemplateVarResource;
use localizator3\localizatorContent;
use localizator3\locProductOption;
use localizator3\locTemplateVarResource;

/**
 * Колонка локализованного значения в запросе mFilter.
 * Соединения копятся на одном объекте, чтобы два фильтра не присоединили таблицу дважды.
 */
class LocalizedColumns
{
    /** @var array<int, array<string, true>> */
    private array $joined = [];

    public function __construct(private \modX $modx)
    {
    }

    public function languageKey(): string
    {
        return (string) $this->modx->getOption('localizator3_key', null, '');
    }

    public function service(): ?\localizator
    {
        $core = $this->modx->getOption(
            'localizator3_core_path',
            null,
            $this->modx->getOption('core_path') . 'components/localizator3/'
        );
        $service = $this->modx->getService('localizator3', 'localizator', $core . 'model/localizator3/');

        return ($service instanceof \localizator) ? $service : null;
    }

    /**
     * Базовый язык при localizator3_default_from_resource читается из документа.
     * Явный fallback в конфиге фильтра этот режим выключает.
     */
    public function readsOriginal(string $lang, array $config): bool
    {
        if (array_key_exists('fallback', $config)) {
            return false;
        }
        $service = $this->service();

        return $service ? $service->shouldUseResourceFields($lang) : false;
    }

    /**
     * Пустой перевод других языков не подменяется оригиналом,
     * если базовый язык читается из документа.
     */
    public function allowOriginalFallback(string $lang, array $config): bool
    {
        if (array_key_exists('fallback', $config)) {
            return (bool) $config['fallback'];
        }
        $service = $this->service();
        if (!$service) {
            return false;
        }
        if ($service->isDefaultFromResource() && !$service->shouldUseResourceFields($lang)) {
            return false;
        }

        return true;
    }

    public function source(array $config): string
    {
        $source = strtolower((string) ($config['source'] ?? 'tv'));
        if ($source === 'res') {
            $source = 'resource';
        }
        if ($source === 'ms_option') {
            $source = 'option';
        }
        if (in_array($source, ['product', 'ms', 'ms_data'], true)) {
            return 'product';
        }
        if ($source === 'resource' || $source === 'field') {
            return 'field';
        }
        if ($source === 'option') {
            return 'option';
        }

        return 'tv';
    }

    public function fieldName(string $filterKey, array $config): string
    {
        $field = (string) ($config['field'] ?? $filterKey);

        return $field !== '' ? $field : $filterKey;
    }

    public function textColumn($query, string $filterKey, string $lang, array $config): ?string
    {
        if ($this->source($config) === 'product') {
            return null;
        }
        if ($this->readsOriginal($lang, $config)) {
            return $this->originalTextColumn($query, $filterKey, $config);
        }

        switch ($this->source($config)) {
            case 'field':
                $field = $this->fieldName($filterKey, $config);
                if (!in_array($field, $this->resourceFields(), true)) {
                    return null;
                }
                $this->joinActiveContent($query, $lang, $filterKey, $this->allowOriginalFallback($lang, $config));

                return $this->allowOriginalFallback($lang, $config)
                    ? "COALESCE(NULLIF(L3C_{$this->suffix($filterKey)}.{$field}, ''), modResource.{$field})"
                    : "L3C_{$this->suffix($filterKey)}.{$field}";

            case 'option':
                return $this->optionColumn($query, $filterKey, $lang, $config);

            default:
                $tvId = $this->tvId($this->fieldName($filterKey, $config));
                if (!$tvId) {
                    return null;
                }

                return $this->tvColumn($query, $tvId, $lang, $filterKey, $this->allowOriginalFallback($lang, $config));
        }
    }

    public function numericExpression($query, string $filterKey, string $lang, array $config): ?string
    {
        $column = $this->textColumn($query, $filterKey, $lang, $config);
        if ($column === null) {
            return null;
        }

        return 'CAST(REPLACE(' . $column . ", ',', '.') AS DECIMAL(20,4))";
    }

    public function originalTextColumn($query, string $filterKey, array $config): ?string
    {
        if ($this->source($config) === 'product') {
            return null;
        }
        $field = $this->fieldName($filterKey, $config);
        if ($this->source($config) === 'field') {
            if (!in_array($field, $this->resourceFields(), true)) {
                return null;
            }

            return 'modResource.' . $field;
        }
        if ($this->source($config) === 'option') {
            return $this->optionColumn($query, $filterKey, '', $config);
        }
        $tvId = $this->tvId($field);
        if (!$tvId) {
            return null;
        }
        $alias = 'TvOrig_' . $tvId;
        $this->joinOnce($query, $alias, modTemplateVarResource::class, [
            "{$alias}.contentid = modResource.id",
            "{$alias}.tmplvarid" => $tvId,
        ]);

        return "{$alias}.value";
    }

    private function tvColumn($query, int $tvId, string $lang, string $filterKey, bool $fallback): string
    {
        $this->joinActiveContent($query, $lang, $filterKey, $fallback);
        $alias = 'L3Tv_' . $tvId;
        $this->joinOnce($query, $alias, locTemplateVarResource::class, [
            "{$alias}.contentid = modResource.id",
            "{$alias}.tmplvarid" => $tvId,
            "{$alias}.key" => $lang,
        ]);
        if (!$fallback) {
            return "{$alias}.value";
        }
        $orig = 'TvOrig_' . $tvId;
        $this->joinOnce($query, $orig, modTemplateVarResource::class, [
            "{$orig}.contentid = modResource.id",
            "{$orig}.tmplvarid" => $tvId,
        ]);

        return "COALESCE(NULLIF({$alias}.value, ''), {$orig}.value)";
    }

    private function optionColumn($query, string $filterKey, string $lang, array $config): ?string
    {
        $class = (string) ($config['option_class'] ?? '');
        if ($class === '' && $this->modx->services->has('ms3')) {
            $class = 'MiniShop3\\Model\\msProductOption';
        }
        if ($class === '') {
            return null;
        }
        $productField = (string) ($config['option_product_field'] ?? 'product_id');
        $keyField = (string) ($config['option_key_field'] ?? 'key');
        $valueField = (string) ($config['option_value_field'] ?? 'value');
        $optionKey = $this->fieldName($filterKey, $config);
        $suffix = $this->suffix($optionKey);
        $mo = 'MO_' . $suffix;
        $this->joinOnce($query, $mo, $class, [
            "{$mo}.{$productField} = modResource.id",
            "{$mo}.{$keyField}" => $optionKey,
        ]);
        if ($lang === '' || $this->readsOriginal($lang, $config)) {
            return "{$mo}.{$valueField}";
        }
        $l3 = 'L3O_' . $suffix;
        $this->joinOnce($query, $l3, locProductOption::class, [
            "{$l3}.product_option_id = {$mo}.id",
            "{$l3}.key" => $lang,
        ]);

        return $this->allowOriginalFallback($lang, $config)
            ? "COALESCE(NULLIF({$l3}.value, ''), {$mo}.{$valueField})"
            : "{$l3}.value";
    }

    private function joinActiveContent($query, string $lang, string $filterKey, bool $fallback): void
    {
        if ($lang === '') {
            return;
        }
        $alias = 'L3C_' . $this->suffix($filterKey);
        $criteria = [
            "{$alias}.resource_id = modResource.id",
            "{$alias}.key" => $lang,
            "{$alias}.active" => 1,
        ];
        $this->joinOnce($query, $alias, localizatorContent::class, $criteria, $fallback ? 'left' : 'inner');
    }

    private function joinOnce($query, string $alias, string $class, array $criteria, string $type = 'left'): void
    {
        $queryId = spl_object_id($query);
        if (isset($this->joined[$queryId][$alias])) {
            return;
        }
        if ($type === 'inner') {
            $query->innerJoin($class, $alias, $criteria);
        } else {
            $query->leftJoin($class, $alias, $criteria);
        }
        $this->joined[$queryId][$alias] = true;
    }

    private function tvId(string $name): int
    {
        $tv = $this->modx->getObject(modTemplateVar::class, ['name' => $name]);

        return $tv ? (int) $tv->get('id') : 0;
    }

    private function suffix(string $value): string
    {
        $suffix = (string) preg_replace('/[^A-Za-z0-9_]/', '_', $value);

        return $suffix !== '' ? $suffix : 'f';
    }

    /** @return list<string> */
    private function resourceFields(): array
    {
        return [
            'pagetitle', 'longtitle', 'menutitle', 'seotitle', 'keywords',
            'introtext', 'description', 'content',
        ];
    }
}
