<?php

/**
 * Типы фильтра и адрес с префиксом языка. Событие создаёт mFilter.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $scriptProperties
 */

if (!class_exists(\MFilter\MFilter::class)
    || !class_exists(\MFilter\Handlers\FilterTypes\NumberFilterType::class)
    || !class_exists(\MFilter\Services\Router\UrlBuilder::class)
) {
    return;
}

$mfilter = $scriptProperties['mfilter'] ?? null;
if (!$mfilter instanceof \MFilter\MFilter) {
    return;
}

$core = dirname(__DIR__, 3);
$mfilterPath = $core . '/model/localizator3/mfilter/';
require_once $mfilterPath . 'FilterUrl.php';
require_once $mfilterPath . 'LocalizedColumns.php';
require_once $mfilterPath . 'FilterContextIds.php';
require_once $mfilterPath . 'LocalizatorFilterType.php';
require_once $mfilterPath . 'LocalizatorNumberFilterType.php';
require_once $mfilterPath . 'LocalizedUrlBuilder.php';
require_once $mfilterPath . 'LocalizedSlugManager.php';
require_once $mfilterPath . 'CategoryLabels.php';

$columns = new \localizator3\MFilter\LocalizedColumns($modx);
$registry = $mfilter->getFilterTypesRegistry();
$registry->register(
    'localizator',
    new \localizator3\MFilter\LocalizatorFilterType($modx, $mfilter, $columns)
);
$registry->register(
    'number',
    new \localizator3\MFilter\LocalizatorNumberFilterType($modx, $mfilter, $columns)
);

if (class_exists(\MFilter\Handlers\FilterTypes\ParentsFilterType::class)) {
    require_once $mfilterPath . 'LocalizedParentsFilterType.php';
    $registry->register(
        'parents',
        new \localizator3\MFilter\LocalizedParentsFilterType($modx, $mfilter)
    );
}
if (class_exists(\MFilter\Handlers\FilterTypes\MS3CategoriesFilterType::class)) {
    require_once $mfilterPath . 'LocalizedMs3CategoriesFilterType.php';
    $registry->register(
        'ms3_categories',
        new \localizator3\MFilter\LocalizedMs3CategoriesFilterType($modx, $mfilter)
    );
}

try {
    $property = new \ReflectionProperty($mfilter, 'urlBuilder');
    $current = $property->getValue($mfilter);
    if (!$current instanceof \localizator3\MFilter\LocalizedUrlBuilder) {
        $property->setValue($mfilter, new \localizator3\MFilter\LocalizedUrlBuilder($modx, $mfilter));
    }
} catch (\ReflectionException $e) {
    $modx->log(\modX::LOG_LEVEL_ERROR, '[localizator3] mFilter urlBuilder is not replaceable');
}

if (class_exists(\MFilter\Services\Slug\SlugManager::class)) {
    try {
        $property = new \ReflectionProperty($mfilter, 'slugManager');
        $current = $property->getValue($mfilter);
        if (!$current instanceof \localizator3\MFilter\LocalizedSlugManager) {
            $property->setValue($mfilter, new \localizator3\MFilter\LocalizedSlugManager($modx, $mfilter, $columns));
        }
    } catch (\ReflectionException $e) {
        $modx->log(\modX::LOG_LEVEL_ERROR, '[localizator3] mFilter slugManager is not replaceable');
    }
}

$topic = trim((string) $modx->getOption('localizator3_mfilter_lexicon', null, ''));
if ($topic !== '') {
    $modx->lexicon->load($topic);
}
