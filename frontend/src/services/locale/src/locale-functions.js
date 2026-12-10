import { createI18n } from 'vue-i18n'
import { utilsH } from '@/core/helpers/utils-helper.js'
import { useLocaleStore } from '@/services/locale/src/locale-store.js'
import { DEFAULT_LOCALE } from '@/config/locale-config.js'

const state = {
  translater: undefined,
  localeSource: undefined,
  messageLoadings: {},
}

const setTranslater = translater_instance => {
  state.translater = translater_instance
  return state.translater
}

const getTranslater = () => {
  return state.translater
}

const setLocaleSource = localeSource => {
  state.localeSource = localeSource
}

const currentLocale = () => {
  return state.localeSource?.() ?? useLocaleStore().get()
}

const vueTranslate = (message, params) => {
  return localeFunctions
    .getTranslater()
    .global.t(message, params ?? {}, { locale: localeFunctions.currentLocale() })
}

const loadLocaleMessages = async locale => {
  state.translater.global.setLocaleMessage(locale, await internals.getLocaleMessage(locale))
}

const ensureLocaleMessages = locale => {
  state.messageLoadings[locale] ??= internals.loadLocaleMessagesOnce(locale)

  return state.messageLoadings[locale]
}

const init = () => {
  state.messageLoadings = {}
  return localeFunctions.setTranslater(createI18n({ locale: DEFAULT_LOCALE, legacy: false }))
}

export const localeFunctions = {
  setTranslater,
  getTranslater,
  setLocaleSource,
  currentLocale,
  vueTranslate,
  loadLocaleMessages,
  ensureLocaleMessages,
  init,
}

const getLocaleMessage = async locale => {
  const version = internals.getAppVersion()
  const base = utilsH.isSsr() ? (globalThis.__SSR_ORIGIN__ ?? '') : ''
  const response = await fetch(`${base}/locales/app-translate-${locale}-${version}.json`)
  return response.json()
}

const loadLocaleMessagesOnce = async locale => {
  try {
    await localeFunctions.loadLocaleMessages(locale)
  } catch (error) {
    delete state.messageLoadings[locale]
    throw error
  }
}

const getAppVersion = () => {
  return __APP_VERSION__.replaceAll('.', '_')
}

export const internals = {
  loadLocaleMessagesOnce,
  getLocaleMessage,
  getAppVersion,
}
