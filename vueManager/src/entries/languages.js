/**
 * Entry: страница Localizator3 (вкладки «Локализации» и «Словарь»).
 * Vue-стек предоставляется VueTools через Import Map; здесь только регистрация
 * нужных PrimeVue-компонентов и монтирование корневого компонента.
 */
import '../base.css'

import { createLocalizatorApp } from '../app/createLocalizatorApp.js'
import { ConfirmationService, ToastService } from 'primevue'
import {
  Toast,
  ConfirmDialog,
  DataTable,
  Column,
  Button,
  InputText,
  Textarea,
  Dialog,
  Checkbox,
  Tag,
  IconField,
  InputIcon,
  Select,
  Tabs,
  TabList,
  Tab,
  TabPanels,
  TabPanel,
} from 'primevue'

import HomePanel from '../components/HomePanel.vue'

const components = {
  Toast,
  ConfirmDialog,
  DataTable,
  Column,
  Button,
  InputText,
  Textarea,
  Dialog,
  Checkbox,
  Tag,
  IconField,
  InputIcon,
  Select,
  Tabs,
  TabList,
  Tab,
  TabPanels,
  TabPanel,
}

const container = document.getElementById('localizator3-languages-app')
if (container) {
  const app = createLocalizatorApp(HomePanel, {}, { components })
  app.use(ConfirmationService)
  app.use(ToastService)
  app.mount(container)
}
