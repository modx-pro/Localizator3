<?php

/**
 * OnHandleRequest handler — finds localization from request.
 *
 * Full pages with `q` are resolved on OnMODXInit, before another plugin on
 * this event can sendForward. This handler covers the site root (empty `q`)
 * and a `q` that another plugin rewrote after OnMODXInit. XHR to a page is
 * resolved here too: OnMODXInit treats it as connector language (Referer).
 *
 * connector.php already resolved the language in OnMODXInit. A second
 * findLocalization() sees an empty or assets `q` and would switch back
 * to the root language.
 *
 * @var \MODX\Revolution\modX $modx
 * @var localizator $localizator
 */

if ($modx->context->key == 'mgr' || !$modx->getOption('friendly_urls')) {
    return;
}

$script = (string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['SCRIPT_FILENAME'] ?? '');
if (stripos($script, 'connector.php') !== false) {
    return;
}

$q_var = $modx->getOption('request_param_alias', null, 'q');
$raw = $_REQUEST[$q_var] ?? '';
$request = is_string($raw) ? $raw : '';
if ($localizator->resolvedRequest !== null && $localizator->resolvedRequest === $request) {
    return;
}

$localizator->findLocalization($_SERVER['HTTP_HOST'] ?? '', $request);
