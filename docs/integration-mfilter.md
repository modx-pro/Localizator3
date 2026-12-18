# Фильтры каталога по переводам

Как отфильтровать каталог mFilter по переводам Localizator3.

[Оглавление документации](./README.md)

## Задача

Чекбоксы и ползунки берут значения из перевода открытой страницы. Подписи приходят из вашего лексикона. Адрес фильтра сохраняет префикс языка.

mFilter читает документ, TV и опции miniShop3. Таблицы Localizator3 он не открывает. Ниже свой тип фильтра на событии `OnMFilterInit`.

| Что фильтруете | `type` | Дополнительно |
| --- | --- | --- |
| Список значений | `localizator` | чекбоксы |
| Число, ползунок | `number` | `"localizator": true` |

Ползунок mFilter рисует только для типа `number`. Тип `localizator` рисует список.

Нужны MODX 3, дружественные URL, Localizator3 и mFilter со событием `OnMFilterInit`. Ключ языка берите из `$modx->getOption('localizator3_key')`.

## Шаг 1. Разложите файлы

Создайте каталог `core/components/localizator_mfilter/` и положите в него пять файлов. Имена и вложенность такие. Плагин из шага 2 только подключает `plugin.php`.

```text
core/components/localizator_mfilter/
├── plugin.php
├── LocalizedColumns.php
├── LocalizatorFilterType.php
├── LocalizatorNumberFilterType.php
└── lexicon/
    ├── ru/default.inc.php
    └── en/default.inc.php
```

Дальше в тексте каждый файл целиком. Копируйте его под тем же именем.

## Шаг 2. Создайте плагин

В менеджере: Элементы, Плагины, Создать. Имя любое, например `LocalizatorMFilter`. Код плагина только подключает файл.

```php
<?php

/**
 * @var \MODX\Revolution\modX $modx
 * @var \MFilter\MFilter $mfilter
 */
$path = MODX_CORE_PATH . 'components/localizator_mfilter/plugin.php';
if (is_file($path)) {
    require $path;
}
```

На вкладке «Системные события» включите `OnMFilterInit`. Приоритет оставьте `0`. Сохраните плагин и убедитесь, что он не выключен.

Событие вызывается и для обычной страницы, и для `assets/components/mfilter/api.php`. К этому моменту `cultureKey` уже равен языку страницы. Иначе подписи на втором языке останутся от первого.

## Шаг 3. Зарегистрируйте типы

Файл `plugin.php` подключает классы, подменяет тип `number` и кладёт словарь в память. Свой словарь нужен потому, что обновление mFilter затирает его лексикон.

```php
<?php

/**
 * Регистрация типов фильтра Localizator3. Событие OnMFilterInit.
 *
 * @var \MODX\Revolution\modX $modx
 * @var \MFilter\MFilter $mfilter
 */

$corePath = MODX_CORE_PATH . 'components/localizator_mfilter/';
require_once $corePath . 'LocalizedColumns.php';
require_once $corePath . 'LocalizatorFilterType.php';
require_once $corePath . 'LocalizatorNumberFilterType.php';

$mfilter->getFilterTypesRegistry()->register(
    'localizator',
    new \LocalizatorMFilter\LocalizatorFilterType($modx, $mfilter)
);
$mfilter->getFilterTypesRegistry()->register(
    'number',
    new \LocalizatorMFilter\LocalizatorNumberFilterType($modx, $mfilter)
);

$culture = (string) $modx->getOption('cultureKey', null, 'ru');
$topic = $corePath . 'lexicon/' . $culture . '/default.inc.php';
if (!is_file($topic)) {
    $topic = $corePath . 'lexicon/ru/default.inc.php';
}
if (is_file($topic)) {
    $_lang = [];
    include $topic;
    if ($_lang) {
        $modx->lexicon->set($_lang);
    }
}
```

Повторная регистрация `number` заменяет штатный класс. Фильтры без флага `localizator` по-прежнему идут в родительский `NumberFilterType`.

## Шаг 4. Опишите колонки

`LocalizedColumns.php` строит выражение SQL. Один объект копит соединения за запрос, чтобы два фильтра не присоединили одну таблицу дважды.

Базовый язык при `localizator3_default_from_resource` = 1 читается из документа и TV. Остальные языки читаются из таблиц перевода. Пустой перевод у них не подменяется оригиналом. Так же делает `getLocalizedField`.

Ключ `fallback` в конфиге фильтра задаёт это явно. `true` склеивает перевод и оригинал через `COALESCE`. `false` оставляет только перевод.

Поле ресурса берётся из белого списка: `pagetitle`, `longtitle`, `menutitle`, `seotitle`, `keywords`, `introtext`, `description`, `content`. В наборе у такого поля `source` остаётся `resource`.

TV перевода соединяется с `locTemplateVarResource` и с активной строкой `localizatorContent` (`active` = 1). Неактивный перевод в список не попадает.

В классе есть ветка `source` = `option`. На каталоге она не проверялась. Пока ставьте `tv` или `resource`.

```php
<?php

namespace LocalizatorMFilter;

use MODX\Revolution\modTemplateVar;
use MODX\Revolution\modTemplateVarResource;
use localizator3\localizatorContent;
use localizator3\locProductOption;
use localizator3\locTemplateVarResource;

/**
 * Колонка локализованного значения в запросе mFilter.
 * Алиасы копятся на объекте: один тип фильтра обрабатывает несколько ключей за запрос.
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
        $source = (string) ($config['source'] ?? 'tv');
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
```

## Шаг 5. Добавьте список

`LocalizatorFilterType.php` наследует `AbstractFilterType`. `getType()` возвращает `localizator`. Условие списка смотрит и в перевод, и в исходную колонку, если они различаются.

Ярлык в адресе mFilter часто хранит исходное значение. Вторая колонка нужна, чтобы такой адрес находил те же ресурсы, что и чекбокс с текстом перевода.

```php
<?php

namespace LocalizatorMFilter;

use MFilter\Handlers\FilterTypes\AbstractFilterType;
use MODX\Revolution\modResource;

/**
 * Список значений по переводу Localizator3.
 * Базовый язык при localizator3_default_from_resource берётся из документа.
 */
class LocalizatorFilterType extends AbstractFilterType
{
    private LocalizedColumns $columns;

    public function __construct(\modX $modx, $mfilter)
    {
        parent::__construct($modx, $mfilter);
        $this->columns = new LocalizedColumns($modx);
    }

    public function getType(): string
    {
        return 'localizator';
    }

    public function buildQuery($query, string $filterKey, array $values, array $config)
    {
        $lang = $this->columns->languageKey();
        $values = array_values(array_filter(array_map('strval', (array) $values), 'strlen'));
        if ($lang === '' || !$values) {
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
        if ($lang === '') {
            return [];
        }

        $ids = $this->scopeIds($context)
            ?? $this->getProductIdsByParents($context['parents'] ?? [], $context['secondary_ids'] ?? []);
        $ids = array_values(array_filter(array_map('intval', (array) $ids)));
        if (!$ids) {
            return [];
        }

        $query = $this->modx->newQuery(modResource::class, ['id:IN' => $ids]);
        $column = $this->columns->textColumn($query, $filterKey, $lang, $config);
        if ($column === null) {
            return [];
        }

        $query->select(["{$column} AS val", 'COUNT(modResource.id) AS cnt']);
        $query->where("{$column} IS NOT NULL AND {$column} != ''");
        $query->groupby($column);

        $rows = [];
        if ($query->prepare() && $query->stmt->execute()) {
            while ($row = $query->stmt->fetch(\PDO::FETCH_ASSOC)) {
                $rows[] = [
                    'value' => $row['val'],
                    'label' => $row['val'],
                    'count' => (int) $row['cnt'],
                ];
            }
        }
        usort($rows, static fn ($a, $b) => $b['count'] <=> $a['count']);

        return $rows;
    }
}
```

## Шаг 6. Добавьте ползунок

`LocalizatorNumberFilterType.php` наследует `NumberFilterType`. Если флага `localizator` нет, либо язык базовый и читается из документа, метод вызывает родителя.

Иначе диапазон считается выражением `CAST(REPLACE(колонка, ',', '.') AS DECIMAL(20,4))`. В этой ветке родителя вызывать нельзя. Его индекс и поле TV смотрят в исходные значения.

`getSuggestions` сначала считает полный диапазон без `filtered_ids`, затем доступные границы по уже отфильтрованным id.

```php
<?php

namespace LocalizatorMFilter;

use MFilter\Handlers\FilterTypes\NumberFilterType;
use MODX\Revolution\modResource;

/**
 * Числовой диапазон. Без флага localizator работает штатный тип.
 * С флагом границы читаются так же, как getLocalizedField.
 */
class LocalizatorNumberFilterType extends NumberFilterType
{
    private LocalizedColumns $columns;

    public function __construct(\modX $modx, $mfilter)
    {
        parent::__construct($modx, $mfilter);
        $this->columns = new LocalizedColumns($modx);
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

        $ids = $this->scopeIds($context)
            ?? $this->getProductIdsByParents($context['parents'] ?? [], $context['secondary_ids'] ?? []);
        $range = $this->rangeForIds($filterKey, $lang, $config, array_map('intval', (array) $ids));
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

        $narrow = $this->rangeForIds($filterKey, $lang, $config, array_map('intval', $filtered));
        $full['availableMin'] = $narrow['min'];
        $full['availableMax'] = $narrow['max'];

        return $full;
    }

    private function usesLocalization(array $config): bool
    {
        return !empty($config['localizator']);
    }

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
```

## Шаг 7. Напишите словарь

Два файла с одними ключами. Имена ключей ваши. В примере цвет и число мест. Добавьте ключ на каждое поле фильтра и пару `l3m.from` / `l3m.to` для ползунка.

`lexicon/ru/default.inc.php`:

```php
<?php

$_lang['l3m.color'] = 'Цвет';
$_lang['l3m.seats'] = 'Места';
$_lang['l3m.from'] = 'от';
$_lang['l3m.to'] = 'до';
```

`lexicon/en/default.inc.php`:

```php
<?php

$_lang['l3m.color'] = 'Color';
$_lang['l3m.seats'] = 'Seats';
$_lang['l3m.from'] = 'from';
$_lang['l3m.to'] = 'to';
```

Если файла для `cultureKey` нет, `plugin.php` берёт `lexicon/ru/default.inc.php`.

Строка `[[%ключ]]` в подписи фильтра выводится как есть. mFilter понимает `@LEXICON:ключ` и вызывает `$modx->lexicon()`. Если лексикон вернул сам ключ, на странице остаётся ключ.

В чанке ползунка замените вызов словаря mFilter на свой ключ. Штатная строка выглядит так:

```fenom
{$_modx->lexicon('mfilter.from')}
```

Поставьте:

```fenom
{'l3m.from' | lexicon}
```

То же для `mfilter.to` и `l3m.to`. Если подпись сидит в `placeholder`, соберите её так:

```fenom
placeholder="{'l3m.from' | lexicon} {$min}"
```

## Шаг 8. Отметьте фильтры в наборе

Откройте набор фильтров каталога. У списка смените `type` на `localizator` и пропишите `label`. У числа оставьте `type` = `number` и добавьте `"localizator": true`.

`source` и имя TV не меняйте. Ключ объекта совпадает с именем TV или поля, если отдельное `field` не задано.

```json
"color": {
    "type": "localizator",
    "source": "tv",
    "label": "@LEXICON:l3m.color"
},
"seats": {
    "type": "number",
    "source": "tv",
    "localizator": true,
    "label": "@LEXICON:l3m.seats"
}
```

Флаг `localizator` ставьте на числовой TV, в переводе которого лежит число. Строка с единицами, например `12.5 м`, для ползунка не годится. На втором языке фильтр пропадёт. Форма mFilter пропускает число, если `min` не меньше `max`. У такого поля флаг снимите. Ползунок останется на исходных числах, подпись возьмётся из лексикона.

`CAST` берёт ведущее число. Перевод `10/12` попадает в диапазон «от 10».

Поле ресурса, например название:

```json
"pagetitle": {
    "type": "localizator",
    "source": "resource",
    "label": "@LEXICON:l3m.pagetitle"
}
```

## Шаг 9. Поправьте адрес формы

`mfilterform` пишет в `{$formAttrs}` атрибут `data-base-url`. Значение собирается как `'/' . ltrim($modx->makeUrl($resourceId), '/')`. На проверенной странице там URI ресурса без префикса языка. Скрипт mFilter подставляет этот путь как абсолютный. Со страницы `/en/katalog/` пагинация уходит на `/katalog/`. Cookie `localizator3_key` при этом остаётся `en`.

Второй атрибут `data-base-url` браузер не читает. Первое вхождение побеждает. Меняйте значение внутри `{$formAttrs}`, в начале чанка формы, до тега `<form{$formAttrs}>`.

```fenom
{set $l3Base = $_modx->config.base_url ~ $_modx->resource.uri}
{set $formAttrs = $formAttrs | replace : ('data-base-url="/' ~ $_modx->resource.uri ~ '"') : ('data-base-url="' ~ $l3Base ~ '"')}
```

У Localizator3 `base_url` уже со слэшами: `/` или `/en/`. URI вида `katalog/` дописывается следом.

Откройте исходный код страницы. В теге `form` должен быть один `data-base-url`, и на втором языке он начинается с `/en/`. Если замена ничего не нашла, скопируйте из HTML кусок `data-base-url="..."` целиком и подставьте его в первый аргумент `replace`.

## Шаг 10. Поправьте выдачу и пагинацию

В чанке результатов штатная строка такая:

```fenom
{var $baseUrl = $_modx->resource.uri}
```

Атрибут обёртки: `data-base-url="/{$baseUrl}"`. Ведущий слэш плюс `base_url` даёт `//` или `/en//`. Замените атрибут целиком:

```fenom
data-base-url="{$_modx->config.base_url}{$_modx->resource.uri | esc}"
```

В чанке пагинации ссылки собираются от `{$baseUrl}`. Штатное начало:

```fenom
{var $baseUrl = $baseUrl ?: $_modx->resource.uri}
```

Ветка `?:` не сработает, если `$baseUrl` уже передан. Задайте переменную явно. Разделитель страницы в чанке не трогайте. Это `page` и значение `mfilter.url_separator`.

```fenom
{var $baseUrl = $_modx->config.base_url ~ $_modx->resource.uri}
```

## Шаг 11. Проверьте язык на прямой странице

mFilter на `OnHandleRequest` вызывает `sendForward`, если в адресе есть сегмент фильтра. Пока язык не записан, `localizator3_key` пустой. Лексикон отдаёт ключи. `{... | intval}` в карточке даёт 0. Английский адрес страницы при `base_url` = `/` отвечает 404. Префикс языка не снят.

Клик по номеру страницы это не показывает. Ссылку собирает JS и обходит маршрутизатор. Откройте адрес из пагинации в новой вкладке. На обоих языках код 200. В карточке число из перевода. Ссылки пагинации на втором языке начинаются с префикса языка.

В коде Localizator3 после [правки #60](https://github.com/modx-pro/Localizator3/issues/60) язык пишется на `OnMODXInit`, если `q` уже не пустой. Приоритет `OnHandleRequest` в сборке `-100`. Обновление пакета записывает пакетные приоритеты всех событий плагина и заменяет ручной.

Пока на сайте старый обработчик без разбора `q`, поставьте приоритет `-100` у события `OnHandleRequest` плагина Localizator3. У mFilter оставьте `0`. Меньшее число выполняется раньше.

## Шаг 12. Очистите кэш

Правка перевода видна в списке фильтра после очищения кэша MODX и кэша mFilter. Кэш MODX: Управление, Очистить кэш. Кэш mFilter: `POST /assets/components/mfilter/connector.php?route=/maintenance/clear-cache`.

Кэш значений `cache_ttl` в этой схеме не включался.

## Что открыть на сайте

Пройдите список на базовом языке и на втором. Адрес второй страницы берите из пагинации и открывайте его напрямую.

1. Базовый язык. Подписи из вашего словаря. Чекбоксы из значений документа или TV. Ползунок с числами `от` и `до`. `data-base-url` равен `base_url` плюс URI ресурса.
2. Второй язык. Те же блоки на языке страницы. Чекбоксы из перевода. Пустой перевод не подменяется оригиналом.
3. Два фильтра вместе. Выдача сужается. Счётчик в `data-total` уменьшается.
4. Адрес с сегментом фильтра на обоих языках. На втором языке путь начинается с префикса. Ярлык может остаться исходным значением. Условие `OR` всё равно находит ресурсы.
5. Прямой заход на страницу из пагинации, не клик. Оба языка отвечают 200. В карточке не `0` и не ключ лексикона.
6. Смените одно значение перевода, очистите оба кэша, обновите страницу. В списке новое значение. Верните прежнее и очистите кэш ещё раз.

## Почему так

`getValues` у числа возвращает `min`, `max` и `type` = `range`. У списка это строки `value`, `label`, `count`. Один тип на оба случая оставляет ползунок без диапазона.

Запасной оригинал для всех языков расходится с `getLocalizedField`. При включённом `localizator3_default_from_resource` базовый язык живёт в документе. Остальные языки живут в таблицах перевода.

Ярлык адреса и текст чекбокса могут быть на разных языках. Условие `IN` по обеим колонкам принимает и старый ярлык, и значение из перевода.

## Если не работает

| Что на странице | Куда смотреть |
| --- | --- |
| Подпись `[[%ключ]]` или голый ключ | В `label` нужен `@LEXICON:ключ`. Файл лексикона подключён в `OnMFilterInit`, вызван `lexicon->set`. Если перевод равен ключу, mFilter оставляет ключ |
| На втором языке пропал ползунок | В переводе не число, `min` не меньше `max`, форма такой фильтр пропускает. Снимите `localizator` |
| Адрес фильтра на втором языке с пустой выдачей | Ярлык резолвится в исходное значение, а `WHERE` смотрит только в таблицу перевода. В `buildQuery` нужна колонка оригинала через `OR` |
| Пагинация со второго языка открывает первый | В `data-base-url` и в `{$baseUrl}` нет `base_url`. Первый атрибут в HTML побеждает. Смотрите исходный код, не вторую копию атрибута |
| Прямой адрес страницы показывает ключи лексикона и 0 в карточке, второй язык отвечает 404 | Старый Localizator3: `OnMODXInit` не разбирает `q`, приоритет `OnHandleRequest` такой же, как у mFilter (`0`). Обновите пакет или поставьте приоритет `-100` |
| В диапазон «от 10» попала строка `10/12` | `CAST(... AS DECIMAL)` читает ведущее число |
| В карточке `0`, хотя фильтр верный | Пустой перевод и `{... \| intval}` дают 0. Заполните поле перевода и поставьте `active` = 1 |
