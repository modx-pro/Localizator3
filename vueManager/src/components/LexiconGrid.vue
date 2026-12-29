<template>
  <div class="lexicon-grid vueApp">
    <header class="lexicon-grid__intro">
      <h1 class="lexicon-grid__title">
        {{ lx.localizator_lexicon || 'Dictionary' }}
      </h1>
      <p class="loc-section-bar">
        {{ lx.localizator3_lexicon_section_desc || 'Site lexicon keys (namespace localizator3, topic site). Values are resolved by the active language cultureKey.' }}
      </p>
    </header>

    <div class="loc-toolbar lexicon-grid__toolbar">
      <IconField class="lexicon-grid__search">
        <InputIcon class="pi pi-search" />
        <InputText
          id="lexicon-search"
          v-model="searchInput"
          :placeholder="lx.localizator_grid_search || 'Search'"
          :aria-label="lx.localizator_grid_search || 'Search'"
          @keyup.enter="applySearch"
        />
      </IconField>
      <Select
        id="lexicon-language"
        :model-value="selectedLanguage"
        @update:model-value="changeLanguage"
        :options="languageOptions"
        option-label="name"
        option-value="name"
        :aria-label="lx.localizator_lexicon_language || 'Language'"
        :placeholder="lx.localizator_lexicon_language || 'Language'"
        class="lexicon-grid__language"
      />
      <span class="loc-toolbar__spacer" aria-hidden="true" />
      <Button
        v-if="canManageLexicon"
        :label="lx.localizator_translate || 'Auto-translate'"
        icon="pi pi-language"
        severity="secondary"
        :loading="translating"
        :disabled="translating"
        @click="confirmTranslate"
      />
      <Button
        v-if="canManageLexicon"
        :label="lx.localizator_lexicon_create || 'Add a translation'"
        icon="pi pi-plus"
        :severity="saveSeverity"
        @click="openCreateDialog"
      />
    </div>

    <div class="loc-panel">
      <DataTable
        :value="items"
        :loading="loading"
        :lazy="true"
        :paginator="true"
        :rows="rows"
        :total-records="totalRecords"
        :first="first"
        data-key="name"
        striped-rows
        scrollable
        @page="onPage"
      >
        <template #empty>
          {{ lx.localizator3_lexicon_empty || 'No keys for this language yet.' }}
        </template>
        <Column field="name" :header="lx.localizator_lexicon_name || 'Name (key)'" style="width: 24rem" />
        <Column field="value" :header="lx.localizator_lexicon_value || 'Value'" />
        <Column field="language" :header="lx.localizator_lexicon_language || 'Language'" style="width: 6rem" />
        <Column field="editedon" :header="lx.last_modified || 'Modified'" style="width: 11rem" />
        <Column :header="lx.localizator_grid_actions || 'Actions'" style="width: 5rem">
          <template #body="{ data }">
            <div class="loc-row-actions">
              <Button
                icon="pi pi-pencil"
                severity="secondary"
                text
                rounded
                size="small"
                :title="lx.localizator_item_update || 'Edit'"
                :aria-label="lx.localizator_item_update || 'Edit'"
                @click="openEditDialog(data)"
              />
            </div>
          </template>
        </Column>
      </DataTable>
    </div>

    <Dialog
      v-model:visible="dialogVisible"
      :header="isEdit ? (lx.localizator_item_update || 'Edit') : (lx.localizator_lexicon_create || 'Add a translation')"
      modal
      :style="{ width: 'min(92vw, 40rem)' }"
      :closable="true"
      appendTo="self"
      @hide="closeDialog"
    >
      <form @submit.prevent="submitForm" class="loc-form">
        <div class="loc-form-grid">
          <div class="loc-form-field">
            <label for="lexicon-name" class="loc-form-label">
              {{ lx.localizator_lexicon_name || 'Name (key)' }}
              <span class="loc-form-label__required">*</span>
            </label>
            <InputText id="lexicon-name" v-model="formData.name" required :disabled="isEdit" />
          </div>
          <div class="loc-form-field">
            <label class="loc-form-label">
              {{ lx.localizator_lexicon_language || 'Language' }}
              <span class="loc-form-label__required">*</span>
            </label>
            <Select
              v-model="formData.language"
              :aria-label="lx.localizator_lexicon_language || 'Language'"
              :options="languageOptions"
              option-label="name"
              option-value="name"
              :disabled="isEdit"
              required
            />
          </div>
          <div class="loc-form-field loc-form-field--full">
            <label for="lexicon-value" class="loc-form-label">
              {{ lx.localizator_lexicon_value || 'Value' }}
            </label>
            <Textarea id="lexicon-value" v-model="formData.value" rows="4" />
            <small class="loc-form-hint">
              {{ lx.localizator3_lexicon_hint || 'Keys live in native MODX lexicons; file-based values can be overridden in the database.' }}
            </small>
          </div>
        </div>
        <div class="loc-form-footer">
          <Button type="button" :label="lx.localizator_cancel || 'Cancel'" severity="secondary" @click="closeDialog" />
          <Button
            type="submit"
            :label="isEdit ? (lx.localizator_save || 'Save') : (lx.localizator_lexicon_create || 'Add a translation')"
            icon="pi pi-check"
            :severity="saveSeverity"
            :disabled="saving"
          />
        </div>
      </form>
    </Dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { getPrimarySaveSeverity } from '../app/primevueTheme.js'
import {
  useConnector,
  useLexicon,
  useConfirmAction,
} from '../composables/index.js'

const LEXICON_NAMESPACE = 'localizator3'
const LEXICON_TOPIC = 'site'

const saveSeverity = getPrimarySaveSeverity()

const connectorUrl = typeof localizator !== 'undefined' && localizator?.config?.connector_url
  ? localizator.config.connector_url
  : '/assets/components/localizator3/connector.php'

const coreConnectorUrl = typeof MODx !== 'undefined' && MODx?.config?.connector_url
  ? MODx.config.connector_url
  : '/connectors/index.php'

const modAuth = typeof localizator !== 'undefined' && localizator?.config?.modAuth
  ? localizator.config.modAuth
  : (typeof MODx !== 'undefined' && MODx?.config?.modAuth) || ''

const rawLexicon = ref({})
const { lexicon, t } = useLexicon(rawLexicon)
const lx = computed(() => lexicon.value)

const connector = useConnector(connectorUrl, modAuth)
const coreConnector = useConnector(coreConnectorUrl, modAuth)
const { showSuccess, showError, confirmAction } = useConfirmAction(lexicon)

const languageOptions = ref([])
const selectedLanguage = ref('')

const canManageLexicon = computed(() => Boolean(
  typeof localizator !== 'undefined' && localizator?.config?.canManageLexicon
))
const searchInput = ref('')
const loading = ref(false)
const saving = ref(false)
const translating = ref(false)
const dialogVisible = ref(false)
const isEdit = ref(false)
const items = ref([])
const totalRecords = ref(0)
const first = ref(0)
const rows = ref(20)
const formData = ref({ name: '', language: '', value: '' })

function loadLexicon() {
  const next = {}
  if (typeof localizator !== 'undefined' && localizator.config?.lexicon) {
    Object.assign(next, localizator.config.lexicon)
  }
  if (typeof MODx !== 'undefined' && MODx.lang) {
    for (const [key, value] of Object.entries(MODx.lang)) {
      if (key.startsWith('localizator') || key === 'last_modified') {
        next[key] = value
      }
    }
  }
  rawLexicon.value = next
}

async function loadLanguages() {
  try {
    const data = await connector.post('mgr/lexicon/getlanguages')
    const list = (data.results || []).map((item) => ({ name: item.name })).filter((item) => item.name)
    languageOptions.value = list.length ? list : [{ name: defaultLanguage() }]
    if (!list.some((item) => item.name === selectedLanguage.value)) {
      selectedLanguage.value = list[0]?.name || defaultLanguage()
    }
  } catch (e) {
    languageOptions.value = [{ name: defaultLanguage() }]
    selectedLanguage.value = defaultLanguage()
    showError(e.message)
  }
}

function defaultLanguage() {
  return (typeof MODx !== 'undefined' && MODx.config?.manager_language) || 'en'
}

async function loadEntries() {
  loading.value = true
  try {
    const params = {
      start: first.value,
      limit: rows.value,
      sort: 'name',
      dir: 'ASC',
      namespace: LEXICON_NAMESPACE,
      topic: LEXICON_TOPIC,
      language: selectedLanguage.value || defaultLanguage(),
    }
    const query = searchInput.value.trim()
    if (query) {
      params.query = query
    }
    const data = await coreConnector.post('Workspace/Lexicon/GetList', params)
    items.value = data.results || []
    totalRecords.value = Number(data.total || 0)
  } catch (e) {
    showError(e.message)
  } finally {
    loading.value = false
  }
}

function onPage(event) {
  first.value = event.first
  rows.value = event.rows
  return loadEntries()
}

function applySearch() {
  first.value = 0
  return loadEntries()
}

function changeLanguage(language) {
  if (!language || language === selectedLanguage.value) {
    return
  }
  selectedLanguage.value = language
  first.value = 0
  return loadEntries()
}

function openCreateDialog() {
  isEdit.value = false
  formData.value = {
    name: '',
    language: selectedLanguage.value || defaultLanguage(),
    value: '',
  }
  dialogVisible.value = true
}

function openEditDialog(row) {
  isEdit.value = true
  formData.value = {
    name: row.name,
    language: row.language || selectedLanguage.value || defaultLanguage(),
    value: row.value || '',
  }
  dialogVisible.value = true
}

function closeDialog() {
  dialogVisible.value = false
}

async function submitForm() {
  const { name, language, value } = formData.value
  if (!name.trim() || !language) {
    return
  }
  saving.value = true
  try {
    if (isEdit.value) {
      await coreConnector.post('Workspace/Lexicon/UpdateFromGrid', {
        data: JSON.stringify({
          namespace: LEXICON_NAMESPACE,
          topic: LEXICON_TOPIC,
          language,
          name,
          value,
        }),
      })
    } else {
      await coreConnector.post('Workspace/Lexicon/Create', {
        namespace: LEXICON_NAMESPACE,
        topic: LEXICON_TOPIC,
        language,
        name: name.trim(),
        value,
      })
    }
    dialogVisible.value = false
    showSuccess(t('localizator3_lexicon_saved', 'Dictionary entry saved'))
    await loadEntries()
  } catch (e) {
    showError(e.message)
  } finally {
    saving.value = false
  }
}

function confirmTranslate() {
  confirmAction({
    header: t('localizator_translate', 'Auto-translate'),
    message: t('localizator_translate_confirm', 'Are you sure you want to run auto-translation? This may take a long time.'),
    icon: 'pi pi-language',
    acceptLabel: t('localizator_translate', 'Auto-translate'),
    rejectLabel: t('localizator_cancel', 'Cancel'),
    severity: 'secondary',
    accept: runTranslate,
  })
}

async function runTranslate() {
  translating.value = true
  try {
    const data = await connector.post('mgr/lexicon/translate', {}, { timeout: 600000 })
    const processed = data.object?.processed ?? 0
    const total = data.object?.total ?? 0
    showSuccess((t('localizator_translate_processed', 'Processed: ') || 'Processed: ') + `${processed}/${total}`)
    await loadEntries()
  } catch (e) {
    showError(e.message)
  } finally {
    translating.value = false
  }
}

onMounted(async () => {
  loadLexicon()
  await loadLanguages()
  await loadEntries()
})
</script>
