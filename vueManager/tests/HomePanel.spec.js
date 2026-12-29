import { describe, expect, it, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import HomePanel from '../src/components/HomePanel.vue'

vi.mock('../src/components/LanguagesGrid.vue', () => ({
  default: { template: '<div class="languages-stub" />' },
}))
vi.mock('../src/components/LexiconGrid.vue', () => ({
  default: { template: '<div class="lexicon-stub" />' },
}))

describe('HomePanel', () => {
  beforeEach(() => {
    vi.stubGlobal('localizator', {
      config: {
        lexicon: {
          localizator_languages: 'Локализации',
          localizator_lexicon: 'Словарь',
        },
      },
    })
    vi.stubGlobal('MODx', {
      lang: { localizator_languages: 'Локализации (MODx.lang)', localizator_lexicon: 'Словарь (MODx.lang)' },
    })
  })

  it('renders both Localizations and Dictionary tabs, preferring MODx.lang', async () => {
    const wrapper = mount(HomePanel, {
      global: {
        stubs: {
          Toast: { template: '<div />' },
          ConfirmDialog: { template: '<div />' },
          Tabs: { template: '<div><slot /></div>' },
          TabList: { template: '<div><slot /></div>' },
          Tab: { template: '<button><slot /></button>' },
          TabPanels: { template: '<div><slot /></div>' },
          TabPanel: { template: '<div><slot /></div>' },
        },
      },
    })
    await flushPromises()

    const labels = wrapper.findAll('button').map((b) => b.text())
    expect(labels).toEqual(['Локализации (MODx.lang)', 'Словарь (MODx.lang)'])
    expect(wrapper.find('.languages-stub').exists()).toBe(true)
    expect(wrapper.find('.lexicon-stub').exists()).toBe(true)
  })
})
