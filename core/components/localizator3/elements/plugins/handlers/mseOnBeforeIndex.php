<?php

/**
 * mseOnBeforeIndex — добавляет локализованные поля в индекс mSearch (MODX 3).
 *
 * Для каждого языка (localizator3_content) создаются поля вида {key}-pagetitle,
 * {key}-description и т.д. со значениями из перевода. Веса полей задаются
 * обработчиком mseOnGetWorkFields по настройке mse_index_fields.
 *
 * API mSearch: params['resource'] (modResource) и params['adapter']; fields нет.
 * Значения берутся из localizator3_content и поля localizator3_content ресурса
 * (которое заполняет mseOnGetWorkFields). Старый формат params['fields'] /
 * params['workFields'] в event->params поддерживается на всякий случай.
 *
 * @see https://docs.modx.pro/components/msearch/
 * @see https://modx.pro/howto/16466 (идея для mSearch2)
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $scriptProperties
 */

$resource = $scriptProperties['resource'] ?? ($modx->event->params['resource'] ?? null);

if (empty($resource)) {
    return;
}
$isResource = $resource instanceof \MODX\Revolution\modResource;
if (!$isResource) {
    return;
}

$legacyFields = null;
if (isset($modx->event->params['fields']) || isset($modx->event->params['workFields'])) {
    $rawFields = $modx->event->params['fields'] ?? $modx->event->params['workFields'] ?? [];
    if (is_string($rawFields)) {
        $parsed = [];
        foreach (array_map('trim', explode(',', $rawFields)) as $part) {
            if (strpos($part, ':') !== false) {
                list($field, $weight) = explode(':', $part, 2);
                $field = trim($field);
                if ($field !== '') {
                    $parsed[$field] = (int)$weight;
                }
            }
        }
        $legacyFields = $parsed;
    } elseif (is_array($rawFields)) {
        $legacyFields = $rawFields;
    }
    if (empty($legacyFields)) {
        return;
    }
    // Исключаем служебные поля
    unset($legacyFields['comment']);
}

$localizator3Core = $modx->getOption(
    'localizator3_core_path',
    null,
    $modx->getOption('core_path') . 'components/localizator3/'
);
$localizator3Autoload = $localizator3Core . 'vendor/autoload.php';
if (is_file($localizator3Autoload)) {
    require_once $localizator3Autoload;
}

$contentFields = array_diff(
    array_keys($modx->getFields(\localizator3\localizatorContent::class)),
    ['id', 'resource_id']
);

$localizator = $modx->getService('localizator3', 'localizator', $localizator3Core . 'model/localizator3/');
$defaultFromResource = $localizator instanceof localizator && $localizator->isDefaultFromResource();
$defaultLanguageKey = $localizator instanceof localizator ? $localizator->getDefaultLanguageKey() : '';

$contents = $modx->getCollection(\localizator3\localizatorContent::class, ['resource_id' => $resource->get('id'), 'active' => 1]);
if (!empty($contents)) {
    foreach ($contents as $content) {
        if ($defaultFromResource && $defaultLanguageKey !== '' && $content->get('key') === $defaultLanguageKey) {
            continue;
        }
        $values = $content->toArray();
        foreach ($values as $field => $value) {
            if (!in_array($field, $contentFields, true)) {
                continue;
            }
            if ($value === null || $value === '') {
                continue;
            }
            $fieldKey = $content->get('key') . '-' . $field;
            if ($legacyFields !== null && !array_key_exists($fieldKey, $legacyFields)) {
                continue;
            }
            $resource->set($fieldKey, $value);
        }
    }
}

if ($defaultFromResource && $defaultLanguageKey !== '') {
    $values = $resource->toArray();
    foreach ($values as $field => $value) {
        if (!in_array($field, $contentFields, true)) {
            continue;
        }
        if ($value === null || $value === '') {
            continue;
        }
        $fieldKey = $defaultLanguageKey . '-' . $field;
        if ($legacyFields !== null && !array_key_exists($fieldKey, $legacyFields)) {
            continue;
        }
        if ($resource->get($fieldKey) === null) {
            $resource->set($fieldKey, $value);
        }
    }
}

if ($legacyFields !== null) {
    $modx->event->params['fields'] = $legacyFields;
    if (isset($modx->event->params['workFields'])) {
        $modx->event->params['workFields'] = $legacyFields;
    }
}
$modx->event->params['resource'] = $resource;
