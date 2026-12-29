<?php

/**
 * mseOnGetWorkFields — добавляет локализованные поля в список полей для индексации.
 *
 * Расширяет mse_index_fields полями вида {key}-pagetitle для каждого языка.
 * API mSearch (MODX 3): params['fields'] передаётся по ссылке как [field => weight]
 * вместе с params['resource']. Возврат обработчика и $modx->event->_output игнорируются.
 * Старый формат params['fields'] / params['workFields'] в event->params поддерживается на всякий случай.
 *
 * @see https://docs.modx.pro/components/msearch/
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $scriptProperties
 */

$localizator3Core = $modx->getOption(
    'localizator3_core_path',
    null,
    $modx->getOption('core_path') . 'components/localizator3/'
);
$localizator3Autoload = $localizator3Core . 'vendor/autoload.php';
if (is_file($localizator3Autoload)) {
    require_once $localizator3Autoload;
}

$parseLocalizator3IndexFields = static function ($raw) {
    if (is_array($raw)) {
        return $raw;
    }
    if (!is_string($raw)) {
        return null;
    }
    $parsed = [];
    foreach (array_map('trim', explode(',', $raw)) as $part) {
        if (strpos($part, ':') !== false) {
            list($field, $weight) = explode(':', $part, 2);
            $field = trim($field);
            if ($field !== '') {
                $parsed[$field] = (int)$weight;
            }
        }
    }
    return $parsed;
};

if (isset($scriptProperties['fields'])) {
    // Реальный API mSearch: $fields по ссылке.
    $fields = &$scriptProperties['fields'];
    $fields = $parseLocalizator3IndexFields($fields);
    if ($fields === null) {
        return;
    }
} elseif (isset($modx->event->params['fields'])) {
    // Legacy: строка или массив в event->params.
    $fields = $parseLocalizator3IndexFields($modx->event->params['fields']);
    if ($fields === null) {
        return;
    }
} elseif (isset($modx->event->params['workFields'])) {
    $fields = $parseLocalizator3IndexFields($modx->event->params['workFields']);
    if ($fields === null) {
        return;
    }
} else {
    return;
}

if (empty($fields)) {
    return;
}

$contentFields = array_diff(
    array_keys($modx->getFields(\localizator3\localizatorContent::class)),
    ['id', 'resource_id']
);

$langs = $modx->getCollection(\localizator3\localizatorLanguage::class, ['active' => 1]);
if (empty($langs)) {
    return;
}

$localizator3Resource = $scriptProperties['resource'] ?? ($modx->event->params['resource'] ?? null);

if (!$localizator3Resource instanceof \MODX\Revolution\modResource) {
    return;
}

$baseFields = array_intersect(array_keys($fields), $contentFields);
foreach ($langs as $lang) {
    $key = $lang->get('key');
    foreach ($baseFields as $field) {
        $fieldKey = $key . '-' . $field;
        if (!isset($fields[$fieldKey])) {
            $fields[$fieldKey] = $fields[$field];
        }
    }
}

if (isset($scriptProperties['fields'])) {
    $scriptProperties['fields'] = $fields;
} elseif (isset($modx->event->params['workFields'])) {
    $modx->event->params['workFields'] = $fields;
} else {
    $modx->event->params['fields'] = $fields;
}
