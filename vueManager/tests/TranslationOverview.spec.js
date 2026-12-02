import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import TranslationOverview from '../src/components/shared/TranslationOverview.vue'

const fields = [
  { key: 'pagetitle', label: 'Title' },
  { key: 'introtext', label: 'Intro' },
]

function render(props = {}) {
  return mount(TranslationOverview, {
    props: {
      languages: [
        { key: 'en', label: 'English' },
        { key: 'ru', label: 'Russian' },
      ],
      items: [
        { key: 'en', active: true, pagetitle: 'Filled', introtext: '' },
      ],
      fields,
      lexicon: {},
      selectedKey: 'en',
      ...props,
    },
  })
}

describe('TranslationOverview', () => {
  it('shows the fill percentage for existing translations', () => {
    const rows = render().findAll('tbody tr')
    expect(rows[0].text()).toContain('50%')
  })

  it('shows a readable active state for each translation', () => {
    const rows = render().findAll('tbody tr')
    expect(rows[0].text()).toContain('Enabled')
    expect(rows[1].text()).toContain('Disabled')
  })

  it('shows a missing translation for languages without a record', () => {
    const rows = render().findAll('tbody tr')
    expect(rows[1].text()).toContain('No translation')
  })

  it('marks the current language row', () => {
    const rows = render().findAll('tbody tr')
    expect(rows[0].classes()).toContain('loc-overview__row--current')
    expect(rows[1].classes()).not.toContain('loc-overview__row--current')
  })

  it('emits the language key when a row is clicked', () => {
    const wrapper = render()
    wrapper.findAll('.loc-overview__link')[1].trigger('click')
    expect(wrapper.emitted('select')).toEqual([['ru']])
  })
})
