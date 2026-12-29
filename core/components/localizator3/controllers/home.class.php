<?php

/**
 * The home manager controller for localizator.
 *
 * Vue-UI (languages.min.js) — вкладки «Локализации» и «Словарь»; Vue-стек даёт
 * VueTools ≥1.1.2-pl через Import Map. Без VueTools показывается lexicon-сообщение.
 */

require_once dirname(__DIR__) . '/Localizator3VueControllerTrait.php';

class Localizator3homeManagerController extends modExtraManagerController
{
    use Localizator3VueControllerTrait;

    /** @var localizator $localizator */
    public $localizator;


    /**
     *
     */
    public function initialize()
    {
        $path = $this->modx->getOption(
            'localizator3_core_path',
            null,
            $this->modx->getOption('core_path') . 'components/localizator3/'
        ) . 'model/localizator3/';
        $this->localizator = $this->modx->getService('localizator3', 'localizator', $path);
        parent::initialize();
    }


    /**
     * @return array
     */
    public function getLanguageTopics()
    {
        return array('localizator3:default');
    }


    /**
     * @return bool
     */
    public function checkPermissions()
    {
        return true;
    }


    /**
     * @return null|string
     */
    public function getPageTitle()
    {
        return $this->modx->lexicon('localizator3');
    }


    /**
     * @return void
     */
    public function loadCustomCssJs()
    {
        $this->addCss($this->localizator->versionedAsset('css/mgr/main.css'));
        $this->addCss($this->localizator->versionedAsset('css/mgr/bootstrap.buttons.css'));

        $lexiconKeys = array(
            'localizator_languages', 'localizator_languages_section_desc',
            'localizator_stats_total', 'localizator_stats_active', 'localizator_stats_inactive',
            'localizator_language_create', 'localizator_language_update',
            'localizator_key', 'localizator_language_name', 'localizator_language_http_host',
            'localizator_language_http_host_hint', 'localizator_language_http_host_placeholder',
            'localizator_language_cultureKey', 'localizator_language_description', 'localizator_active',
            'localizator_grid_search', 'localizator_grid_actions', 'localizator_item_update',
            'localizator_item_create', 'localizator_item_enable', 'localizator_item_disable',
            'localizator_item_remove', 'localizator_items_remove', 'localizator_items_remove_confirm',
            'localizator_cancel', 'localizator_success', 'localizator_error', 'localizator_save',
            'localizator_language_updated', 'localizator_language_created', 'localizator_deleted',
            'localizator_enabled', 'localizator_disabled', 'localizator3_vuetools_required',
            'localizator3_unsaved_title', 'localizator3_unsaved_message',
            'localizator3_save_and_switch', 'localizator3_discard_and_switch', 'localizator3_stay',
            'localizator3_overview_title', 'localizator3_overview_filled', 'localizator3_overview_missing',
            'localizator3_duplicate_title', 'localizator3_duplicate_source', 'localizator3_duplicate_target',
            'localizator3_duplicate_button', 'localizator3_duplicate_done', 'localizator_content_err_duplicate_params',
            'localizator_content_err_save',
            'localizator3_batch_title', 'localizator3_batch_button', 'localizator3_batch_button_short',
            'localizator3_batch_hint', 'localizator3_batch_result',
            'localizator3_seo_title_hint', 'localizator3_seo_description_hint', 'localizator3_seo_keywords_hint',
            'localizator3_cancel',
            'localizator3_duplicate_hint', 'localizator3_duplicate_target_hint', 'localizator3_duplicate_note',
            'localizator_lexicon', 'localizator_lexicon_create', 'localizator_lexicon_name',
            'localizator_lexicon_language', 'localizator_lexicon_value',
            'localizator_translate', 'localizator_translate_confirm', 'localizator_translate_processed',
            'localizator3_lexicon_section_desc', 'localizator3_lexicon_hint',
            'localizator3_lexicon_empty', 'localizator3_lexicon_saved',
            'last_modified',
        );
        $lexicon = array();
        foreach ($lexiconKeys as $k) {
            $lexicon[$k] = $this->modx->lexicon($k);
        }
        $this->localizator->config['lexicon'] = $lexicon;

        $assetsPath = $this->modx->getOption(
            'localizator3_assets_path',
            null,
            $this->modx->getOption('assets_path') . 'components/localizator3/'
        );
        $vueLanguagesExists = is_file($assetsPath . 'js/mgr/vue-dist/languages.min.js');
        $vueToolsOk = $this->requireVueTools();

        if ($vueLanguagesExists && $vueToolsOk) {
            $modAuth = $this->modx->user ? $this->modx->user->getUserToken('mgr') : '';
            $this->localizator->config['modAuth'] = $modAuth;
            $this->localizator->config['canManageLexicon'] = (bool)$this->modx->hasPermission('lexicons');
            $this->addHtml('<script type="text/javascript">
            localizator = { config: ' . json_encode(
                $this->localizator->config,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ) . ' };
            localizator.config.connector_url = "' . $this->localizator->config['connectorUrl'] . '";
            </script>');
            // Component-scoped CSS entry; тема/PrimeIcons даёт VueTools (vuetools.css).
            $this->addCss($this->localizator->versionedAsset('css/mgr/vue-dist/languages.min.css'));
            // Lean ES-модуль: vue/pinia/primevue резолвятся через Import Map VueTools.
            $langJsUrl = $this->localizator->versionedAsset('js/mgr/vue-dist/languages.min.js');
            $this->addVueModule($langJsUrl);
        } else {
            // VueTools — обязательная зависимость. Без неё (или без собранного бандла)
            // показываем понятное сообщение вместо удалённого ExtJS grid.
            $this->addHtml('<script type="text/javascript">
            document.addEventListener("DOMContentLoaded", function() {
                var el = document.getElementById("localizator3-languages-app");
                if (el) { el.innerHTML = "<p style=\"padding:1rem\">" + ' . json_encode($this->modx->lexicon('localizator3_vuetools_required')) . ' + "</p>"; }
            });
            </script>');
        }
    }


    /**
     * @return string
     */
    public function getTemplateFile()
    {
        // Шаблон единственный — Vue-контейнер. ExtJS-вариант (home.tpl) удалён.
        return $this->localizator->config['templatesPath'] . 'home_vue.tpl';
    }
}
