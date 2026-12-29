<?php

return [
    'localizator3' => [
        'file' => 'plugin.localizator',
        'description' => 'localizator3_plugin_desc',
        'events' => [
            'OnTVFormPrerender' => [],
            'OnTVFormSave' => [],
            'OnDocFormPrerender' => [],
            'OnManagerPageBeforeRender' => [],
            // Load FetchLocalizator autoload before pdoTools/MS3 factories resolve pdotools_fetch_class
            'OnMODXInit' => ['priority' => -1000],
            // Before routers that sendForward on the same event (mFilter and others use 0).
            'OnHandleRequest' => ['priority' => -100],
            'OnPageNotFound' => [],
            'OnLoadWebDocument' => ['priority' => 10],
            'OnDocFormSave' => [],
            'OnEmptyTrash' => [],
            'pdoToolsOnFenomInit' => [],
            'mseOnBeforeIndex' => [],
            'mseOnGetWorkFields' => [],
            'OnSaveLocalization' => [],
            // mFilter creates this event. The handler returns when mFilter is not installed.
            'OnMFilterInit' => [],
        ],
    ],
];
