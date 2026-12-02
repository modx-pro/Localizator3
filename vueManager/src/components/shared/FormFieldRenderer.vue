<template>
  <div
    class="loc-form-field"
    :class="fieldClass"
  >
    <label
      v-if="field.caption && !(field.type === 'tv' && field.tvType === 'hidden')"
      :for="inputId"
      class="loc-form-label"
    >
      {{ field.caption }}
      <span v-if="field.required" class="loc-form-label__required">*</span>
      <span
        v-if="field.type === 'tv' && field.description"
        class="loc-form-label__desc"
      >{{ field.description }}</span>
    </label>

    <TvFieldControl
      v-if="field.type === 'tv'"
      :field="field"
      :model-value="modelValue"
      @update:model-value="updateValue"
    />

    <RichtextField
      v-else-if="field.type === 'richtext'"
      :id="inputId"
      :name="field.field"
      :model-value="modelValue"
      :required="field.required"
      :rows="rows"
      @update:model-value="updateValue"
    />

    <InputText
      v-else-if="field.type === 'text'"
      :id="inputId"
      :model-value="modelValue"
      :required="field.required"
      :maxlength="maxlength || undefined"
      @update:model-value="updateValue"
    />

    <Textarea
      v-else-if="field.type === 'textarea'"
      :id="inputId"
      :model-value="modelValue"
      :required="field.required"
      :rows="rows"
      :maxlength="maxlength || undefined"
      @update:model-value="updateValue"
    />

    <InputNumber
      v-else-if="field.type === 'number'"
      :input-id="inputId"
      :model-value="modelValue"
      @update:model-value="updateValue"
      fluid
    />

    <Select
      v-else-if="field.type === 'select'"
      :input-id="inputId"
      :model-value="modelValue"
      :options="options"
      option-label="name"
      option-value="key"
      :placeholder="field.caption"
      :disabled="disabled"
      :empty-message="emptyMessage"
      @update:model-value="updateValue"
    />

    <div v-else class="loc-form-unsupported">
      Unsupported field type: {{ field.type }}
    </div>

    <small v-show="hint" class="loc-form-hint">{{ hint }}</small>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { InputText, Textarea, InputNumber, Select } from 'primevue'
import RichtextField from './RichtextField.vue'
import TvFieldControl from './TvFieldControl.vue'

const props = defineProps({
  field: {
    type: Object,
    required: true,
  },
  modelValue: {
    type: [String, Number, Array, Object, null],
    default: null,
  },
  fieldClass: {
    type: [String, Object, Array],
    default: '',
  },
  rows: {
    type: Number,
    default: 4,
  },
  maxlength: {
    type: Number,
    default: 0,
  },
  hint: {
    type: String,
    default: '',
  },
  options: {
    type: Array,
    default: () => [],
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  emptyMessage: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:modelValue'])

const inputId = computed(() => `field-${props.field.field}`)

function updateValue(value) {
  emit('update:modelValue', value)
}
</script>

<style scoped>
.loc-form-hint {
  color: var(--loc-text-muted, #5c656b);
  font-size: 0.75rem;
}
</style>
