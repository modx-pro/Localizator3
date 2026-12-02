<template>
  <section class="loc-overview">
    <h3 class="loc-overview__title">
      {{ lexicon.localizator3_overview_title || 'Translation overview' }}
    </h3>
    <div class="loc-overview__scroll">
      <table class="loc-overview__table">
        <thead>
          <tr>
            <th>{{ lexicon.localizator_language || 'Language' }}</th>
            <th>{{ lexicon.localizator_item_active || 'Active' }}</th>
            <th>{{ lexicon.localizator3_overview_filled || 'Filled' }}</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="row in rows"
            :key="row.key"
            :class="{ 'loc-overview__row--current': row.key === selectedKey }"
          >
            <td>
              <button
                type="button"
                class="loc-overview__link"
                @click="$emit('select', row.key)"
              >
                {{ row.label }}
              </button>
            </td>
            <td>
              <span
                class="loc-overview__status"
                :class="row.active ? 'loc-overview__status--on' : 'loc-overview__status--off'"
              >
                <span
                  class="pi"
                  :class="row.active ? 'pi-check-circle' : 'pi-minus-circle'"
                  aria-hidden="true"
                />
                {{ statusLabel(row.active) }}
              </span>
            </td>
            <td>
              <template v-if="row.item">
                <span class="loc-overview__percent">{{ row.percent }}%</span>
                <span class="loc-overview__bar">
                  <span class="loc-overview__bar-fill" :style="{ width: row.percent + '%' }" />
                </span>
              </template>
              <span v-else class="loc-overview__missing">
                {{ lexicon.localizator3_overview_missing || 'No translation' }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  languages: {
    type: Array,
    default: () => [],
  },
  items: {
    type: Array,
    default: () => [],
  },
  fields: {
    type: Array,
    default: () => [],
  },
  lexicon: {
    type: Object,
    default: () => ({}),
  },
  selectedKey: {
    type: String,
    default: '',
  },
})

defineEmits(['select'])

const itemsByKey = computed(() => {
  const result = {}
  for (const item of props.items) {
    if (item.key) {
      result[item.key] = item
    }
  }
  return result
})

function isFilled(value) {
  if (value === null || value === undefined || value === '') {
    return false
  }
  if (Array.isArray(value)) {
    return value.length > 0
  }
  return true
}

function statusLabel(active) {
  if (active) {
    return props.lexicon.localizator_enabled || 'Enabled'
  }
  return props.lexicon.localizator_disabled || 'Disabled'
}

const rows = computed(() => props.languages.map((lang) => {
  const item = itemsByKey.value[lang.key] || null
  let percent = 0
  if (item && props.fields.length) {
    const filled = props.fields.filter(field => isFilled(item[field.key])).length
    percent = Math.round((filled / props.fields.length) * 100)
  }
  return {
    key: lang.key,
    label: lang.label || lang.key,
    item,
    active: !!item && (item.active === true || item.active === 1 || item.active === '1'),
    percent,
  }
}))
</script>

<style scoped>
.loc-overview {
  margin: 0 0 1rem;
  padding: 0.75rem 1rem;
  border: 1px solid var(--loc-border, #e4e4e4);
  border-radius: var(--loc-radius, 0.25rem);
  background: var(--loc-surface, #f8f8f8);
}

.loc-overview__title {
  margin: 0 0 0.5rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.loc-overview__scroll {
  max-height: 12rem;
  overflow: auto;
}

.loc-overview__table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.8125rem;
}

.loc-overview__table th,
.loc-overview__table td {
  padding: 0.25rem 0.5rem;
  text-align: left;
  border-bottom: 1px solid var(--loc-border-soft, #f0f0f0);
}

.loc-overview__row--current {
  background: var(--loc-bg-strip, #f1f1f1);
}

.loc-overview__link {
  border: 0;
  background: transparent;
  color: var(--p-primary-color, #6cb24a);
  cursor: pointer;
  padding: 0;
  font: inherit;
}

.loc-overview__status {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.125rem 0.375rem;
  border-radius: 999px;
  font-size: 0.75rem;
  line-height: 1.2;
}

.loc-overview__status .pi {
  font-size: 0.75rem;
}

.loc-overview__status--on {
  color: #2f6b26;
  background: #e7f4e4;
}

.loc-overview__status--off {
  color: var(--loc-text-muted, #5c656b);
  background: var(--loc-surface-muted, #f1f1f1);
}

.loc-overview__percent {
  display: inline-block;
  min-width: 2.5rem;
}

.loc-overview__bar {
  display: inline-block;
  width: 5rem;
  height: 0.375rem;
  background: var(--loc-border, #e4e4e4);
  border-radius: 999px;
  vertical-align: middle;
}

.loc-overview__bar-fill {
  display: block;
  height: 100%;
  background: var(--loc-primary, #6cb24a);
  border-radius: 999px;
}

.loc-overview__missing {
  color: var(--loc-text-muted, #5c656b);
}
</style>
