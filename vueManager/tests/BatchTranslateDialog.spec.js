import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import BatchTranslateDialog from '../src/components/shared/BatchTranslateDialog.vue'

const languages = [
  { key: 'en', label: 'English' },
  { key: 'de', label: 'German' },
]

function render(props = {}) {
  return mount(BatchTranslateDialog, {
    props: {
      visible: true,
      languages,
      selectedKeys: ['en'],
      result: null,
      lexicon: {},
      busy: false,
      ...props,
    },
    global: {
      stubs: {
        Dialog: { template: '<div><slot /><slot name="footer" /></div>' },
        Button: { template: '<button><slot /></button>' },
        Checkbox: {
          props: ['modelValue'],
          emits: ['update:modelValue'],
          template: '<input type="checkbox" :checked="modelValue" @change="$emit(\'update:modelValue\', $event.target.checked)" />',
        },
      },
    },
  })
}

describe('BatchTranslateDialog', () => {
  it('adds and removes languages from the selection', async () => {
    const wrapper = render()
    const boxes = wrapper.findAll('input[type="checkbox"]')

    boxes[1].setValue(true)
    expect(wrapper.emitted('update:selectedKeys')[0]).toEqual([['en', 'de']])

    await wrapper.setProps({ selectedKeys: ['en', 'de'] })
    boxes[0].setValue(false)
    expect(wrapper.emitted('update:selectedKeys')[1]).toEqual([['de']])
  })

  it('shows the processed count', () => {
    const wrapper = render({ result: { processed: 2, total: 3 } })
    expect(wrapper.text()).toContain('2/3')
  })

  it('emits run when the action is clicked', () => {
    const wrapper = render()
    wrapper.findAll('button')[1].trigger('click')
    expect(wrapper.emitted('run')).toHaveLength(1)
  })
})
