<?php

/**
 * OnSaveLocalization handler — reindexes the resource in mSearch when a localization is saved.
 *
 * Requires mSearch (\MSearch\MSearch) to be installed. The handler checks the resource
 * itself (published, not deleted, searchable); mSearch checks those conditions too.
 * Reindex errors are logged and never break the localization save.
 *
 * @var \MODX\Revolution\modX $modx
 */

if (!$modx->services->has('msearch')) {
    return;
}

try {
    $eventParams = $modx->event->params ?? [];
    $object = $eventParams['localizatorContent']
        ?? $eventParams['object']
        ?? ($scriptProperties['localizatorContent'] ?? $scriptProperties['object'] ?? null);

    if (!$object instanceof \localizator3\localizatorContent) {
        return;
    }

    $resourceId = (int)$object->get('resource_id');
    if ($resourceId <= 0) {
        return;
    }

    $resource = $modx->getObject(\MODX\Revolution\modResource::class, $resourceId);
    if (!$resource instanceof \MODX\Revolution\modResource) {
        return;
    }
    if (!$resource->get('published') || $resource->get('deleted') || !$resource->get('searchable')) {
        return;
    }

    /** @var \MSearch\MSearch $msearch */
    $msearch = $modx->services->get('msearch');
    if (!is_object($msearch) || !method_exists($msearch, 'index')) {
        return;
    }
    $msearch->index($resourceId);
} catch (\Throwable $e) {
    $modx->log(
        \MODX\Revolution\modX::LOG_LEVEL_ERROR,
        '[Localizator3] mSearch auto-reindex failed for resource ' . (isset($resourceId) ? $resourceId : '?')
        . ': ' . $e->getMessage()
    );
}
