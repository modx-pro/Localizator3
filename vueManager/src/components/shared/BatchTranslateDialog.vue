<template>
  <Dialog
    :visible="visible"
    modal
    :header="lexicon.localizator3_batch_title || 'Batch translate'"
    :style="{ width: '30rem' }"
    @update:visible="$emit('update:visible', $event)"
  >
    <p class="loc-batch__hint">
      {{ lexicon.localizator3_batch_hint || 'Choose the languages to translate from the default language.' }}
    </p>
    <div class="loc-batch__list">
      <label
        v-for="lang in languages"
        :key="lang.key"
        class="loc-batch__item"
      >
        <Checkbox
          :model-value="selectedKeys.includes(lang.key)"
          :binary="true"
          :input-id="`batch-${lang.key}`"
          @update:model-value="toggle(lang.key, $event)"
        />
        <span>{{ lang.label || lang.key }}</span>
      </label>
    </div>
    <p v-if="result" class="loc-batch__result">
      {{ lexicon.localizator3_batch_result || 'Processed {processed} of {total} languages.'}}
      {{ formatResult(result) }}
    </p>
    <template #footer>
      <div class="loc-batch__actions">
        <Button
          size="small"
          :label="lexicon.localizator3_cancel || 'Close'"
          severity="secondary"
          text
          @click="$emit('update:visible', false)"
        />
        <Button
          size="small"
          :label="lexicon.localizator3_batch_button || 'Translate selected'"
          icon="pi pi-language"
          :disabled="!selectedKeys.length || busy"
          :loading="busy"
          @click="$emit('run')"
        />
      </div>
    </template>
  </Dialog>
</template>

<script setup>
const props = defineProps({
  visible: { type: Boolean, default: false },
  languages: { type: Array, default: () => [] },
  selectedKeys: { type: Array, default: () => [] },
  result: { type: Object, default: null },
  lexicon: { type: Object, default: () => ({}) },
  busy: { type: Boolean, default: false },
})

const emit = defineEmits(['update:visible', 'update:selectedKeys', 'run'])

function toggle(key, checked) {
  const next = checked
    ? [...new Set([...props.selectedKeys, key])]
    : props.selectedKeys.filter(item => item !== key)
  emit('update:selectedKeys', next)
}

function formatResult(result) {
  if (!result) {
    return ''
  }
  const processed = result.processed ?? 0
  const total = result.total ?? props.languages.length
  return `${processed}/${total}`
}
</script>

<style scoped>
.loc-batch__hint {
  margin: 0 0 0.5rem;
  font-size: 0.8125rem;
  color: var(--loc-text-muted, #5c656b);
}

.loc-batch__list {
  display: grid;
  gap: 0.375rem;
  max-height: 16rem;
  overflow: auto;
}

.loc-batch__item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.loc-batch__result {
  margin-top: 0.75rem;
  font-size: 0.8125rem;
}

.loc-batch__actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 0.5rem;
}
</style>
