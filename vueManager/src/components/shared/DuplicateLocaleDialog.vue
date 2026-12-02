<template>
  <Dialog
    :visible="visible"
    modal
    :style="{ width: '30rem' }"
    @update:visible="$emit('update:visible', $event)"
  >
    <template #header>
      <div class="loc-duplicate__header">
        <span class="pi pi-copy loc-duplicate__header-icon" />
        <span>{{ lexicon.localizator3_duplicate_title || 'Duplicate localization' }}</span>
      </div>
    </template>

    <p class="loc-duplicate__hint">
      {{ lexicon.localizator3_duplicate_hint || 'Copy the fields of one language into a new translation.' }}
    </p>

    <div class="loc-duplicate__flow">
      <label class="loc-duplicate__label loc-duplicate__label--source" for="duplicate-source">
        {{ lexicon.localizator3_duplicate_source || 'Copy from' }}
      </label>
      <label class="loc-duplicate__label loc-duplicate__label--target" for="duplicate-target">
        {{ lexicon.localizator3_duplicate_target || 'Copy to' }}
      </label>

      <Select
        input-id="duplicate-source"
        :model-value="sourceKey"
        :options="sourceOptions"
        option-label="label"
        option-value="value"
        class="loc-duplicate__select loc-duplicate__select--source"
        @update:model-value="$emit('update:sourceKey', $event)"
      />

      <span class="pi pi-arrow-right loc-duplicate__arrow" aria-hidden="true" />

      <Select
        input-id="duplicate-target"
        :model-value="targetKey"
        :options="targetOptions"
        option-label="label"
        option-value="key"
        class="loc-duplicate__select loc-duplicate__select--target"
        @update:model-value="$emit('update:targetKey', $event)"
      />

      <small class="loc-duplicate__target-hint">
        {{ lexicon.localizator3_duplicate_target_hint || 'Only languages without a translation are listed.' }}
      </small>
    </div>

    <div class="loc-duplicate__note">
      <span class="pi pi-info-circle" aria-hidden="true" />
      <span>{{ lexicon.localizator3_duplicate_note || 'Shared TVs are not copied.' }}</span>
    </div>

    <template #footer>
      <div class="loc-duplicate__actions">
        <Button
          size="small"
          :label="lexicon.localizator3_cancel || 'Cancel'"
          severity="secondary"
          text
          @click="$emit('update:visible', false)"
        />
        <Button
          size="small"
          :label="lexicon.localizator3_duplicate_button || 'Duplicate'"
          icon="pi pi-copy"
          :disabled="!sourceKey || !targetKey"
          @click="$emit('confirm')"
        />
      </div>
    </template>
  </Dialog>
</template>

<script setup>
defineProps({
  visible: { type: Boolean, default: false },
  sourceKey: { type: String, default: '' },
  targetKey: { type: String, default: '' },
  sourceOptions: { type: Array, default: () => [] },
  targetOptions: { type: Array, default: () => [] },
  lexicon: { type: Object, default: () => ({}) },
})

defineEmits(['update:visible', 'update:sourceKey', 'update:targetKey', 'confirm'])
</script>

<style scoped>
.loc-duplicate__header {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  font-weight: 600;
}

.loc-duplicate__header-icon {
  color: var(--p-primary-color, #6cb24a);
}

.loc-duplicate__hint {
  margin: 0 0 1rem;
  font-size: 0.8125rem;
  line-height: 1.4;
  color: var(--loc-text-muted, #5c656b);
}

.loc-duplicate__flow {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  grid-template-rows: auto auto auto;
  grid-template-areas:
    "source-label . target-label"
    "source-select arrow target-select"
    ". . target-hint";
  align-items: center;
  gap: 0.375rem 0.75rem;
}

.loc-duplicate__label--source { grid-area: source-label; }
.loc-duplicate__label--target { grid-area: target-label; }
.loc-duplicate__select--source { grid-area: source-select; }
.loc-duplicate__select--target { grid-area: target-select; }
.loc-duplicate__arrow { grid-area: arrow; }

.loc-duplicate__label {
  font-size: 0.8125rem;
  font-weight: 600;
}

.loc-duplicate__select {
  width: 100%;
}

.loc-duplicate__arrow {
  color: var(--loc-text-muted, #5c656b);
  font-size: 0.875rem;
}

.loc-duplicate__target-hint {
  grid-area: target-hint;
  font-size: 0.6875rem;
  line-height: 1.3;
  color: var(--loc-text-muted, #5c656b);
}

.loc-duplicate__note {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-top: 1rem;
  padding: 0.5rem 0.625rem;
  border-left: 3px solid var(--p-primary-color, #6cb24a);
  background: var(--loc-surface, #f8f8f8);
  font-size: 0.75rem;
  line-height: 1.4;
}

.loc-duplicate__note .pi {
  margin-top: 0.1rem;
  color: var(--p-primary-color, #6cb24a);
}

.loc-duplicate__actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 0.5rem;
}
</style>
