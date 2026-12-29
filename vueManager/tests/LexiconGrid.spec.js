import { describe, expect, it, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { h } from 'vue'
import LexiconGrid from '../src/components/LexiconGrid.vue'

const confirmRequire = vi.fn()
const toastAdd = vi.fn()

vi.mock('primevue', () => ({
  useConfirm: () => ({ require: confirmRequire }),
  useToast: () => ({ add: toastAdd }),
}))
vi.mock('../src/app/primevueTheme.js', () => ({
  getPrimarySaveSeverity: () => 'success',
}))

const fetchMock = vi.fn()
const stubRow = { name: 'test', value: 'Тест', language: 'ru', editedon: '' }

function render() {
  return mount(LexiconGrid, {
    global: {
      stubs: {
        IconField: { template: '<div><slot /></div>' },
        InputIcon: { template: '<i />' },
        InputText: {
          props: ['modelValue'],
          emits: ['update:modelValue'],
          template: '<input :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
        },
        Textarea: {
          props: ['modelValue'],
          emits: ['update:modelValue'],
          template: '<textarea :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
        },
        Select: {
          props: ['modelValue', 'options'],
          emits: ['update:modelValue'],
          inheritAttrs: false,
          template: '<select :value="modelValue" @change="$emit(\'update:modelValue\', $event.target.value)"><option value="ru">ru</option><option value="en">en</option></select>',
        },
        Button: {
          props: ['label', 'icon', 'title'],
          emits: ['click'],
          template: '<button :title="title || icon" @click="$emit(\'click\')">{{ label }}</button>',
        },
        DataTable: {
          setup(_, { slots }) {
            return () => h('div', slots.default?.())
          },
        },
        Column: {
          props: ['header'],
          setup(props, { slots }) {
            return () => slots.body
              ? h('div', slots.body({ data: stubRow }))
              : h('span', props.header)
          },
        },
        Dialog: {
          props: ['visible'],
          template: '<div v-if="visible" class="dialog"><slot /></div>',
        },
      },
    },
  })
}

describe('LexiconGrid', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    confirmRequire.mockImplementation((options) => options.accept())
    vi.stubGlobal('localizator', {
      config: {
        connector_url: '/assets/components/localizator3/connector.php',
        modAuth: 'TOKEN',
        canManageLexicon: true,
        lexicon: {
          localizator_lexicon: 'Словарь',
          localizator_lexicon_create: 'Добавить перевод',
          localizator_lexicon_name: 'Имя (ключ)',
          localizator_lexicon_value: 'Значение',
          localizator_lexicon_language: 'Язык',
          localizator_translate: 'Автоперевод',
          localizator_translate_processed: 'Обработано строк: ',
        },
      },
    })
    vi.stubGlobal('MODx', { config: { connector_url: '/connectors/index.php', manager_language: 'ru' } })
    fetchMock.mockImplementation(async (url, options) => {
      const params = new URLSearchParams(options.body)
      const action = params.get('action')
      let payload = { success: true, results: [], total: 0 }
      if (action === 'mgr/lexicon/getlanguages') {
        payload.results = [{ name: 'ru' }, { name: 'en' }]
      } else if (action === 'Workspace/Lexicon/GetList') {
        payload = { success: true, total: 1, results: [stubRow] }
      } else if (action === 'mgr/lexicon/translate') {
        payload = { success: true, object: { total: 2, processed: 2 } }
      }
      return { ok: true, json: async () => payload }
    })
    vi.stubGlobal('fetch', fetchMock)
  })

  it('loads languages and localizator3:site entries', async () => {
    render()
    await flushPromises()

    const actions = fetchMock.mock.calls.map(([, options]) => new URLSearchParams(options.body).get('action'))
    expect(actions).toContain('mgr/lexicon/getlanguages')
    const listCall = fetchMock.mock.calls.find(
      ([, options]) => new URLSearchParams(options.body).get('action') === 'Workspace/Lexicon/GetList'
    )
    const params = new URLSearchParams(listCall[1].body)
    expect(params.get('namespace')).toBe('localizator3')
    expect(params.get('topic')).toBe('site')
    expect(params.get('language')).toBe('ru')
  })

  it('creates an entry via the core lexicon processor', async () => {
    const wrapper = render()
    await flushPromises()

    const addButton = wrapper.findAll('button').find((b) => b.text() === 'Добавить перевод')
    await addButton.trigger('click')
    await wrapper.find('.dialog input').setValue('age.yes')
    await wrapper.find('.dialog select').setValue('en')
    await wrapper.find('.dialog textarea').setValue('Yes')
    await wrapper.find('.dialog form').trigger('submit')
    await flushPromises()

    const createCall = fetchMock.mock.calls.find(
      ([, options]) => new URLSearchParams(options.body).get('action') === 'Workspace/Lexicon/Create'
    )
    expect(createCall).toBeTruthy()
    const params = new URLSearchParams(createCall[1].body)
    expect(params.get('name')).toBe('age.yes')
    expect(params.get('namespace')).toBe('localizator3')
    expect(params.get('topic')).toBe('site')
    expect(params.get('language')).toBe('en')
    expect(params.get('value')).toBe('Yes')
  })

  it('updates an existing entry via Workspace/Lexicon/UpdateFromGrid', async () => {
    const wrapper = render()
    await flushPromises()

    const editButton = wrapper.find('button[title="Edit"]')
    await editButton.trigger('click')
    await wrapper.find('.dialog textarea').setValue('Новое значение')
    await wrapper.find('.dialog form').trigger('submit')
    await flushPromises()

    const updateCall = fetchMock.mock.calls.find(
      ([, options]) => new URLSearchParams(options.body).get('action') === 'Workspace/Lexicon/UpdateFromGrid'
    )
    expect(updateCall).toBeTruthy()
    const data = JSON.parse(new URLSearchParams(updateCall[1].body).get('data'))
    expect(data).toMatchObject({ namespace: 'localizator3', topic: 'site', name: 'test', value: 'Новое значение' })
  })

  it('runs auto-translation through mgr/lexicon/translate after confirmation', async () => {
    const wrapper = render()
    await flushPromises()

    const translateButton = wrapper.find('button[title="pi pi-language"]')
    await translateButton.trigger('click')
    await flushPromises()

    expect(confirmRequire).toHaveBeenCalledTimes(1)
    expect(fetchMock.mock.calls.some(
      ([, options]) => new URLSearchParams(options.body).get('action') === 'mgr/lexicon/translate'
    )).toBe(true)
    expect(toastAdd.mock.calls.some(([toast]) => String(toast.detail).includes('2/2'))).toBe(true)
  })
})
