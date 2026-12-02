import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import FormFieldRenderer from '../src/components/shared/FormFieldRenderer.vue'

const stubs = {
  InputText: {
    emits: ['update:modelValue'],
    template: '<input class="input-text" @input="$emit(\'update:modelValue\', $event.target.value)" />',
  },
  Textarea: { template: '<textarea class="textarea" />' },
  InputNumber: { template: '<input class="input-number" />' },
  Select: { template: '<div class="select" />' },
  RichtextField: {
    props: ['rows', 'name'],
    template: '<textarea class="richtext" :rows="rows" :name="name" />',
  },
  TvFieldControl: { props: ['field'], template: '<div class="tv-control" />' },
}

function render(field, overrides = {}) {
  return mount(FormFieldRenderer, {
    props: { field, ...overrides },
    global: { stubs },
  })
}

describe('FormFieldRenderer', () => {
  it('renders a text field with its caption and required mark', () => {
    const wrapper = render({
      field: 'pagetitle',
      type: 'text',
      caption: 'Title',
      required: true,
    })

    expect(wrapper.find('input.input-text').exists()).toBe(true)
    expect(wrapper.find('label').text()).toContain('Title')
    expect(wrapper.find('.loc-form-unsupported').exists()).toBe(false)
    expect(wrapper.find('.loc-form-label__required').exists()).toBe(true)
  })

  it('uses the RTE component for richtext with the requested rows', () => {
    const wrapper = render(
      { field: 'content', type: 'richtext', caption: 'Content' },
      { rows: 12 },
    )

    const rte = wrapper.find('textarea.richtext')
    expect(rte.exists()).toBe(true)
    expect(rte.attributes('rows')).toBe('12')
  })

  it('delegates TV fields to TvFieldControl and shows the description', () => {
    const wrapper = render({
      field: 'tv1',
      type: 'tv',
      caption: 'Photo',
      description: 'Main photo',
      tvType: 'image',
    })

    expect(wrapper.find('.tv-control').exists()).toBe(true)
    expect(wrapper.find('label').text()).toContain('Main photo')
  })

  it('keeps the control but hides the label for a hidden TV', () => {
    const wrapper = render({
      field: 'tv2',
      type: 'tv',
      caption: 'Hidden',
      tvType: 'hidden',
    })

    expect(wrapper.find('.tv-control').exists()).toBe(true)
    expect(wrapper.find('label').exists()).toBe(false)
  })

  it('emits the edited value', async () => {
    const wrapper = render({ field: 'pagetitle', type: 'text', caption: 'Title' })

    await wrapper.find('input.input-text').setValue('Changed')
    expect(wrapper.emitted('update:modelValue')).toEqual([['Changed']])
  })

  it('applies the field class passed by the caller', () => {
    const wrapper = render(
      { field: 'content', type: 'textarea', caption: 'Content' },
      { fieldClass: { 'loc-form-field--full': true } },
    )

    expect(wrapper.find('.loc-form-field').classes()).toContain('loc-form-field--full')
  })
})
