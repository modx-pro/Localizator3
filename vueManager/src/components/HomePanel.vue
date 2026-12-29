<template>
  <div class="home-panel vueApp">
    <Toast />
    <ConfirmDialog
      group="localizator3"
      :pt="{
        root: { class: 'loc-confirm' },
        pcRejectButton: { class: 'p-button-sm' },
        pcAcceptButton: { class: 'p-button-sm' },
      }"
    />
    <Tabs v-model:value="activeTab" lazy class="content-form-tabs home-panel__tabs">
      <TabList>
        <Tab value="languages">{{ lx.localizator_languages || 'Localizations' }}</Tab>
        <Tab value="lexicon">{{ lx.localizator_lexicon || 'Dictionary' }}</Tab>
      </TabList>
      <TabPanels>
        <TabPanel value="languages">
          <LanguagesGrid />
        </TabPanel>
        <TabPanel value="lexicon">
          <LexiconGrid />
        </TabPanel>
      </TabPanels>
    </Tabs>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import LanguagesGrid from './LanguagesGrid.vue'
import LexiconGrid from './LexiconGrid.vue'

const activeTab = ref('languages')
const rawLexicon = ref({})
const lx = computed(() => rawLexicon.value)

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

onMounted(loadLexicon)
</script>
