<template>
  <Dialog
    :visible="visible"
    modal
    :header="lexicon.localizator3_duplicate_title || 'Duplicate localization'"
    :style="{ width: '28rem' }"
    @update:visible="$emit('update:visible', $event)"
  >
    <div class="loc-duplicate-fields">
      <label>
        {{ lexicon.localizator3_duplicate_source || 'Copy from' }}
        <Select
          :model-value="sourceKey"
          :options="sourceOptions"
          option-label="label"
          option-value="value"
          @update:model-value="$emit('update:sourceKey', $event)"
        />
      </label>
      <label>
        {{ lexicon.localizator3_duplicate_target || 'Copy to' }}
        <Select
          :model-value="targetKey"
          :options="targetOptions"
          option-label="label"
          option-value="key"
          @update:model-value="$emit('update:targetKey', $event)"
        />
      </label>
    </div>
    <template #footer>
      <div class="loc-duplicate-actions">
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
.loc-duplicate-fields {
  display: grid;
  gap: 0.75rem;
}

.loc-duplicate-fields label {
  display: grid;
  gap: 0.25rem;
  font-size: 0.875rem;
}

.loc-duplicate-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 0.5rem;
}
</style>
