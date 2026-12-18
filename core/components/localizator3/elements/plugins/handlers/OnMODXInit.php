<?php

/**
 * OnMODXInit handler — loads xPDO map and resolves the request language.
 *
 * This event runs before OnHandleRequest. A router plugin on OnHandleRequest
 * (mFilter and others) can sendForward and end the request, so the language
 * has to be known already: localizator3_key, cultureKey and base_url.
 *
 * Full pages with `q`: findLocalization(URL).
 * Connectors and XHR: often no page `q` — Referer, then cookie.
 *
 * @var \MODX\Revolution\modX $modx
 * @var localizator $localizator
 */

$include = include($localizator->config['modelPath'] . 'localizator3/plugin.mysql.inc.php');
if (is_array($include)) {
    $processed = array();
    foreach ($include as $class => $map) {
        $mappedClass = $modx->loadClass($class);
        if (!$mappedClass) {
            $mappedClass = $class;
        }
        if (isset($processed[$mappedClass])) {
            continue;
        }
        if (!isset($modx->map[$mappedClass])) {
            continue;
        }
        $processed[$mappedClass] = true;
        // MODX 3: $modx->map is xPDOMap (ArrayAccess); nested
        // $modx->map[$class][$key] = ... does NOT persist (offsetGet
        // returns by value). Merge on a copy, then write back whole map.
        $currentMap = $modx->map[$mappedClass];
        foreach ($map as $key => $values) {
            $current = $currentMap[$key] ?? array();
            $currentMap[$key] = array_merge($current, $values);
        }
        $modx->map[$mappedClass] = $currentMap;
    }
}

$ctx = isset($modx->context) ? (string) $modx->context->key : '';
if ($ctx === 'mgr' || !$modx->getOption('friendly_urls')) {
    return;
}

$script = (string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['SCRIPT_FILENAME'] ?? '');
$isConnector = stripos($script, 'connector.php') !== false;
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strcasecmp((string) $_SERVER['HTTP_X_REQUESTED_WITH'], 'XMLHttpRequest') === 0;

if ($isAjax || $isConnector) {
    $localizator->resolveConnectorLanguage();
    return;
}

$qVar = $modx->getOption('request_param_alias', null, 'q');
$request = isset($_REQUEST[$qVar]) && is_string($_REQUEST[$qVar]) ? $_REQUEST[$qVar] : '';
if ($request !== '') {
    $localizator->resolvedRequest = $request;
    $localizator->findLocalization((string) ($_SERVER['HTTP_HOST'] ?? ''), $request);
}
