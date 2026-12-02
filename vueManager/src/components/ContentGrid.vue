<template>
  <div class="content-grid vueApp">
    <Toast />
    <ConfirmDialog
      group="localizator3"
      :pt="{
        root: { class: 'loc-confirm' },
        pcRejectButton: { class: 'p-button-sm' },
        pcAcceptButton: { class: 'p-button-sm' },
      }"
    />

    <BatchTranslateDialog
      :visible="batchDialogVisible"
      :languages="batchLanguageOptions"
      :selected-keys="batchSelectedKeys"
      :result="batchResult"
      :lexicon="lexicon"
      :busy="loading"
      @update:visible="batchDialogVisible = $event"
      @update:selected-keys="batchSelectedKeys = $event"
      @run="runBatchTranslate"
    />

    <DuplicateLocaleDialog
      :visible="duplicateDialogVisible"
      :source-key="duplicateSourceKey"
      :target-key="duplicateTargetKey"
      :source-options="localeOptions"
      :target-options="duplicateTargetOptions"
      :lexicon="lexicon"
      @update:visible="duplicateDialogVisible = $event"
      @update:source-key="duplicateSourceKey = $event"
      @update:target-key="duplicateTargetKey = $event"
      @confirm="duplicateLocale"
    />

    <Dialog
      v-model:visible="unsavedDialogVisible"
      modal
      :header="lexicon.localizator3_unsaved_title || 'Unsaved changes'"
      :style="{ width: '30rem' }"
    >
      <p>{{ lexicon.localizator3_unsaved_message || 'The current localization has unsaved changes.' }}</p>
      <template #footer>
        <div class="loc-unsaved-actions">
          <Button
            size="small"
            :label="lexicon.localizator3_stay || 'Stay'"
            severity="secondary"
            text
            @click="cancelLocaleChange"
          />
          <Button
            size="small"
            :label="lexicon.localizator3_discard_and_switch || 'Discard and switch'"
            severity="danger"
            outlined
            @click="discardLocaleChange"
          />
          <Button
            size="small"
            :label="lexicon.localizator3_save_and_switch || 'Save and switch'"
            @click="saveAndSwitchLocale"
          />
        </div>
      </template>
    </Dialog>

    <p class="loc-section-bar">
      {{ sectionDesc }}
    </p>

    <TranslationOverview
      v-if="formReady"
      :languages="activeLanguages"
      :items="items"
      :fields="overviewFields"
      :lexicon="lexicon"
      :selected-key="selectedLocaleKey"
      @select="requestLocaleChange"
    />

    <div class="loc-toolbar content-grid__locale-bar">
      <div class="content-grid__locale-group">
        <div class="loc-toolbar__field content-grid__locale-select">
          <label for="content-locale" class="loc-toolbar__label">
            {{ lexicon.localizator_language || 'Language' }}
          </label>
          <Select
            id="content-locale"
            :key="`${selectedLocaleKey}-${localeSelectKey}`"
            :model-value="selectedLocaleKey"
            @update:model-value="requestLocaleChange"
            :options="localeOptions"
            option-label="label"
            option-value="value"
            :placeholder="lexicon.localizator_language || 'Language'"
            :loading="loading"
            :disabled="loading || formConfigLoading || localeOptions.length === 0"
            class="content-grid__locale-dropdown"
          />
        </div>
        <label
          v-if="!isEdit && formReady"
          class="content-grid__publish"
          :title="lexicon.localizator_content_active_desc || undefined"
        >
          <Checkbox
            :model-value="isActiveFlag(form.active)"
            :binary="true"
            input-id="content-active"
            @update:model-value="(checked) => { form.active = checked ? 1 : 0 }"
          />
          <span class="content-grid__publish-label">
            {{ lexicon.localizator_content_active || 'Publish translation' }}
          </span>
        </label>
      </div>
      <div class="loc-toolbar__actions content-grid__actions">
        <Button
          size="small"
          icon="pi pi-check"
          :severity="saveSeverity"
          :aria-label="lexicon.localizator_save || 'Save'"
          :title="lexicon.localizator_save || 'Save'"
          :loading="saving"
          :disabled="!formReady || saving || (!isEdit && !selectedLocaleKey)"
          @click="submitForm"
        />
        <Button
          :label="lexicon.localizator_translate || 'Translate'"
          icon="pi pi-language"
          severity="secondary"
          outlined
          :disabled="!isEdit || !form.key || saving"
          @click="translateCurrent"
        />
        <Button
          :label="lexicon.localizator3_batch_button_short || 'Batch translate'"
          icon="pi pi-language"
          severity="secondary"
          outlined
          :disabled="!batchLanguageOptions.length || loading || saving"
          @click="openBatchDialog"
        />
        <Button
          size="small"
          icon="pi pi-copy"
          severity="secondary"
          outlined
          :aria-label="lexicon.localizator3_duplicate_button || 'Duplicate'"
          :title="lexicon.localizator3_duplicate_button || 'Duplicate'"
          :disabled="!formReady || saving || !duplicateTargetOptions.length"
          @click="openDuplicateDialog"
        />
        <template v-if="isEdit && form.id">
          <Button
            v-if="!isActiveFlag(form.active)"
            size="small"
            icon="pi pi-check-circle"
            severity="success"
            outlined
            :aria-label="lexicon.localizator_item_enable || 'Enable'"
            :title="lexicon.localizator_item_enable || 'Enable'"
            @click="toggleActive(true)"
          />
          <Button
            v-else
            size="small"
            icon="pi pi-power-off"
            severity="secondary"
            outlined
            :aria-label="lexicon.localizator_item_disable || 'Disable'"
            :title="lexicon.localizator_item_disable || 'Disable'"
            @click="toggleActive(false)"
          />
          <Button
            icon="pi pi-trash"
            severity="danger"
            text
            rounded
            :title="lexicon.localizator_item_remove"
            @click="confirmRemoveCurrent"
          />
        </template>
      </div>
    </div>

    <div v-if="formConfigLoading || loading" class="content-grid__loading">
      {{ lexicon.localizator_loading || 'Loading...' }}
    </div>
    <div v-else-if="formConfigError" class="content-grid__empty">
      {{ formConfigError }}
    </div>
    <div v-else-if="!formReady && activeLanguages.length === 0" class="content-grid__empty">
      {{ emptyLanguagesMessage }}
    </div>
    <form v-else-if="formReady" ref="formEl" class="loc-panel loc-form content-grid__form" @submit.prevent="submitForm">
      <Tabs v-model:value="activeTab" class="content-form-tabs">
        <TabList>
          <Tab v-for="tab in visibleTabs" :key="tab.id" :value="tab.id">
            {{ tab.caption }}
          </Tab>
        </TabList>
        <TabPanels>
          <TabPanel v-for="tab in visibleTabs" :key="tab.id" :value="tab.id">
            <div class="loc-form-grid">
              <FormFieldRenderer
                v-for="field in visibleFields(tab)"
                :key="field.field"
                :field="field"
                :field-class="fieldClasses(field)"
                :model-value="field.type === 'tv' ? form[tvFieldName(field)] : form[field.field]"
                :rows="field.field === 'content' ? 12 : (field.type === 'richtext' ? 6 : 4)"
                :maxlength="field.maxlength || 0"
                :hint="field.hint || ''"
                @update:model-value="form[field.type === 'tv' ? tvFieldName(field) : field.field] = $event"
              />
            </div>
          </TabPanel>
        </TabPanels>
      </Tabs>
    </form>
  </div>
</template>

<script setup>
import { computed, toRef, onMounted, watch } from 'vue'
import { getPrimarySaveSeverity } from '../app/primevueTheme.js'
import { useContentForm } from '../composables/useContentForm.js'
import FormFieldRenderer from './shared/FormFieldRenderer.vue'
import TranslationOverview from './shared/TranslationOverview.vue'
import DuplicateLocaleDialog from './shared/DuplicateLocaleDialog.vue'
import BatchTranslateDialog from './shared/BatchTranslateDialog.vue'

const props = defineProps({
  resourceId: { type: Number, required: true },
  connectorUrl: { type: String, required: true },
  modAuth: { type: String, default: '' },
  lexicon: { type: Object, default: () => ({}) },
})

const saveSeverity = getPrimarySaveSeverity()
const unsavedDialogVisible = computed({
  get: () => !!pendingLocaleKey.value,
  set: visible => {
    if (!visible) {
      cancelLocaleChange()
    }
  },
})

const {
  lexicon,
  loading,
  saving,
  items,
  selectedLocaleKey,
  activeLanguages,
  formConfigLoading,
  formConfigError,
  form,
  formEl,
  isEdit,
  activeTab,
  localeOptions,
  formReady,
  overviewFields,
  pendingLocaleKey,
  localeSelectKey,
  duplicateDialogVisible,
  duplicateSourceKey,
  duplicateTargetKey,
  duplicateTargetOptions,
  openDuplicateDialog,
  duplicateLocale,
  batchDialogVisible,
  batchSelectedKeys,
  batchLanguageOptions,
  batchResult,
  openBatchDialog,
  runBatchTranslate,
  requestLocaleChange,
  cancelLocaleChange,
  discardLocaleChange,
  saveAndSwitchLocale,
  sectionDesc,
  emptyLanguagesMessage,
  visibleTabs,
  isActiveFlag,
  visibleFields,
  tvFieldName,
  fieldClasses,
  submitForm,
  translateCurrent,
  toggleActive,
  confirmRemoveCurrent,
  bootstrap,
} = useContentForm({
  resourceId: toRef(props, 'resourceId'),
  connectorUrl: toRef(props, 'connectorUrl'),
  modAuth: toRef(props, 'modAuth'),
  lexicon: toRef(props, 'lexicon'),
})

onMounted(() => {
  bootstrap()
})

watch(() => props.resourceId, () => {
  selectedLocaleKey.value = ''
  bootstrap()
})
</script>

<style scoped>
.loc-unsaved-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.content-grid {
  width: 100%;
  max-width: 100%;
  min-width: 0;
  box-sizing: border-box;
}

.content-grid__locale-bar {
  align-items: flex-end;
  gap: 16px;
  max-width: 100%;
}

.content-grid__locale-group {
  display: flex;
  flex: 1 1 auto;
  flex-wrap: wrap;
    align-items: flex-end;
    gap: 8px 16px;
  min-width: 0;
}

.content-grid__locale-select {
  flex: 0 1 22rem;
  min-width: 12rem;
  max-width: 28rem;
}

.content-grid__locale-dropdown {
  width: 100%;
}

.content-grid__publish {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: var(--loc-control-h, 32px);
  margin: 0;
  padding: 0 2px;
  color: var(--loc-text, #53595f);
  cursor: pointer;
}

.content-grid__publish-label {
  font-size: 13px;
  font-weight: 500;
  line-height: 1.2;
  white-space: nowrap;
}

.content-grid__publish :deep(.p-checkbox) {
  flex-shrink: 0;
}

.content-grid__actions {
  flex: 0 0 auto;
  margin-left: auto;
}

.content-grid__form {
  padding: 0;
}

.loc-form-field--hidden {
  display: none;
}

.content-grid__loading,
.content-grid__empty {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--loc-text-muted, #64748b);
}

.content-form-tabs {
  margin-bottom: 0.25rem;
}
@media (max-width: 720px) {
  .content-grid__locale-select {
    flex: 1 1 100%;
    max-width: none;
  }

  .content-grid__actions {
    margin-left: 0;
    width: 100%;
  }
}
</style>
