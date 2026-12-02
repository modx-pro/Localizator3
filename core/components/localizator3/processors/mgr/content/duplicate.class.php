<?php

/**
 * Duplicate a localization (F2-06).
 *
 * Copies the document fields and the localized TV values of one language into
 * a new language of the same resource. TVs without localizator3_enabled stay
 * out of the translation, as they are shared between languages.
 */
class localizatorContentDuplicateProcessor extends modProcessor
{
    /** @var array */
    protected static $documentFields = [
        'pagetitle', 'longtitle', 'menutitle', 'seotitle',
        'keywords', 'introtext', 'description', 'content',
    ];

    public function checkPermissions()
    {
        if (!$this->modx->getOption('localizator3_check_permissions', null, false, true)) {
            return true;
        }
        $key = trim((string)$this->getProperty('key'));
        $this->permission = "localizatorcontent_save_{$key}";
        return parent::checkPermissions();
    }

    public function process()
    {
        $resourceId = (int)$this->getProperty('resource_id');
        $sourceKey = trim((string)$this->getProperty('source_key'));
        $key = trim((string)$this->getProperty('key'));

        if (!$resourceId || $sourceKey === '' || $key === '' || $sourceKey === $key) {
            return $this->failure($this->modx->lexicon('localizator_content_err_duplicate_params'));
        }
        if ($this->modx->getCount('localizator3\\localizatorContent', [
            'resource_id' => $resourceId,
            'key' => $key,
        ])) {
            return $this->failure($this->modx->lexicon('localizator_content_err_ae'));
        }
        if (!$this->checkPermissions()) {
            return $this->failure($this->modx->lexicon('access_denied'));
        }

        $resource = $this->modx->getObject(\MODX\Revolution\modResource::class, $resourceId);
        if (!$resource) {
            return $this->failure($this->modx->lexicon('localizator_error_no_id'));
        }

        $source = $this->modx->getObject('localizator3\\localizatorContent', [
            'resource_id' => $resourceId,
            'key' => $sourceKey,
        ]);

        $values = [];
        foreach (self::$documentFields as $field) {
            $values[$field] = $source
                ? $source->get($field)
                : $resource->get($field);
        }

        $target = $this->modx->newObject('localizator3\\localizatorContent');
        $target->set('resource_id', $resourceId);
        $target->set('key', $key);
        foreach ($values as $field => $value) {
            $target->set($field, $value);
        }
        $target->set('active', $source ? (int)$source->get('active') : 1);

        if (!$target->save()) {
            return $this->failure($this->modx->lexicon('localizator_content_err_save'));
        }

        $this->copyTvs($resourceId, $sourceKey, $key);

        $this->modx->invokeEvent('OnLocalizatorContentDuplicate', [
            'mode' => 'duplicate',
            'id' => $target->get('id'),
            'resource_id' => $resourceId,
            'source_key' => $sourceKey,
            'key' => $key,
        ]);

        return $this->success('', $target->toArray());
    }

    /**
     * @param int $resourceId
     * @param string $sourceKey
     * @param string $targetKey
     * @return void
     */
    protected function copyTvs($resourceId, $sourceKey, $targetKey)
    {
        $values = $this->modx->getIterator('localizator3\\locTemplateVarResource', [
            'key' => $sourceKey,
            'contentid' => $resourceId,
        ]);
        foreach ($values as $value) {
            $tv = $this->modx->getObject(\MODX\Revolution\modTemplateVar::class, $value->get('tmplvarid'));
            if ($tv && (int)$tv->get('localizator3_enabled') === 0) {
                continue;
            }

            $copy = $this->modx->newObject('localizator3\\locTemplateVarResource');
            $copy->set('key', $targetKey);
            $copy->set('contentid', $resourceId);
            $copy->set('tmplvarid', $value->get('tmplvarid'));
            $copy->set('value', $value->get('value'));
            $copy->save();
        }
    }
}

return 'localizatorContentDuplicateProcessor';
