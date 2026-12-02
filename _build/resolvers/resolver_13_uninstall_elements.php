<?php

/** @var xPDOTransport $transport */
/** @var array $options */
/** @var modX $modx */

if (!$transport->xpdo || !($transport instanceof xPDOTransport)) {
    return false;
}

$modx = $transport->xpdo;

switch ($options[xPDOTransport::PACKAGE_ACTION]) {
    case xPDOTransport::ACTION_UNINSTALL:
        // The component files are removed before this resolver runs, so the
        // cleanup cannot be loaded from them and is kept here.
        $pluginClass = class_exists(\MODX\Revolution\modPlugin::class)
            ? \MODX\Revolution\modPlugin::class
            : 'modPlugin';
        $eventClass = class_exists(\MODX\Revolution\modPluginEvent::class)
            ? \MODX\Revolution\modPluginEvent::class
            : 'modPluginEvent';

        $pluginName = 'localizator3';
        $plugin = $modx->getObject($pluginClass, ['name' => $pluginName]);
        if (!$plugin) {
            break;
        }

        $pluginId = (int)$plugin->get('id');
        $events = $modx->getCollection($eventClass, ['pluginid' => $pluginId]);
        foreach ($events as $event) {
            $event->remove();
        }

        if ($plugin->remove()) {
            $modx->log(modX::LOG_LEVEL_INFO, "[Localizator3] Removed plugin: {$pluginName}");
        } else {
            $modx->log(modX::LOG_LEVEL_ERROR, "[Localizator3] Failed to remove plugin: {$pluginName}");
        }
        break;
}

return true;
