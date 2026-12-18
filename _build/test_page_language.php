<?php

/**
 * Smoke: a full page with q gets its language on OnMODXInit, and OnHandleRequest
 * does not resolve that same q again. An XHR to the same page still takes the
 * language from the URL on OnHandleRequest.
 *
 * Loads the package class before MODX initializes, then includes the package
 * handlers. The installed plugin therefore uses this class, not the site copy.
 * Run: php Extras/localizator3/_build/test_page_language.php
 */

if (!isset($argv[1])) {
    $self = escapeshellarg(__FILE__);
    $php = escapeshellarg(PHP_BINARY);
    passthru($php . ' ' . $self . ' page', $pageCode);
    passthru($php . ' ' . $self . ' xhr', $xhrCode);
    exit(($pageCode || $xhrCode) ? 1 : 0);
}

$scenario = $argv[1];
$packageCore = dirname(__DIR__) . '/core/components/localizator3/';

define('MODX_API_MODE', true);
define('MODX_REQP', false);

$_REQUEST['ctx'] = 'web';
$_REQUEST['q'] = 'en/katalog/page--3/';
$_SERVER['HTTP_HOST'] = 'project.test';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = '443';
$_SERVER['SCRIPT_NAME'] = '/index.php';
unset($_SERVER['HTTP_X_REQUESTED_WITH'], $_COOKIE['localizator3_key']);

if ($scenario === 'xhr') {
    $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    $_SERVER['HTTP_REFERER'] = 'https://project.test/';
    $_COOKIE['localizator3_key'] = 'ru';
}

$candidates = [
    dirname(__DIR__, 3) . '/config.core.php',
    dirname(__DIR__, 2) . '/config.core.php',
];
$config = null;
foreach ($candidates as $path) {
    if (is_file($path)) {
        $config = $path;
        break;
    }
}
if ($config === null) {
    fwrite(STDERR, "config.core.php not found\n");
    exit(1);
}

require $config;
require MODX_CORE_PATH . 'vendor/autoload.php';
require_once $packageCore . 'model/localizator3/localizator.class.php';

$modx = new \MODX\Revolution\modX();
$modx->initialize('web');

$localizator = $modx->getService(
    'localizator3',
    'localizator',
    $packageCore . 'model/localizator3/'
);
if (!($localizator instanceof localizator)) {
    fwrite(STDERR, "localizator service is missing\n");
    exit(1);
}

$modx->setOption('localizator3_key', '');
$modx->localizator3_key = '';
$modx->setOption('cultureKey', 'ru');
$modx->setOption('base_url', '/');
$localizator->resolvedRequest = null;

include $packageCore . 'elements/plugins/handlers/OnMODXInit.php';

$culture = (string) $modx->getOption('cultureKey');
$loc = (string) $modx->getOption('localizator3_key');
$base = (string) $modx->getOption('base_url');

if ($scenario === 'page') {
    $ready = ($culture === 'en' && $loc === 'en' && $base === '/en/');
    echo $ready
        ? "OK page OnMODXInit cultureKey=en localizator3_key=en base_url=/en/\n"
        : "FAIL page OnMODXInit cultureKey={$culture} localizator3_key={$loc} base_url={$base}\n";

    $modx->setOption('cultureKey', 'skip-check');
    include $packageCore . 'elements/plugins/handlers/OnHandleRequest.php';
    $skipped = (string) $modx->getOption('cultureKey') === 'skip-check';
    echo $skipped
        ? "OK page OnHandleRequest skipped the same q\n"
        : "FAIL page OnHandleRequest resolved q again, cultureKey=" . $modx->getOption('cultureKey') . "\n";
    exit(($ready && $skipped) ? 0 : 1);
}

if ($scenario === 'xhr') {
    $notFromUrlYet = ($localizator->resolvedRequest === null);
    include $packageCore . 'elements/plugins/handlers/OnHandleRequest.php';
    $culture = (string) $modx->getOption('cultureKey');
    $loc = (string) $modx->getOption('localizator3_key');
    $base = (string) $modx->getOption('base_url');
    $fromUrl = ($culture === 'en' && $loc === 'en' && $base === '/en/' && $notFromUrlYet);
    echo $fromUrl
        ? "OK xhr OnHandleRequest cultureKey=en localizator3_key=en base_url=/en/\n"
        : "FAIL xhr OnHandleRequest cultureKey={$culture} localizator3_key={$loc} base_url={$base} resolved=" . var_export($localizator->resolvedRequest, true) . "\n";
    exit($fromUrl ? 0 : 1);
}

fwrite(STDERR, "unknown scenario {$scenario}\n");
exit(1);
