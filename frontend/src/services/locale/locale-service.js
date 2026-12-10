import { localeFunctions } from '@/services/locale/src/locale-functions.js'
import { useLocaleStore } from '@/services/locale/src/locale-store.js'
import { cookieHelper } from '@/core/helpers/cookie-helper.js'
import { LOCALE_COOKIE, LOCALE_COOKIE_MAX_AGE_SECONDS } from '@/constants/locale-constants.js'
import { flash } from '@/services/shortcuts/services-shortcut.js'
import { utilsH } from '@/core/helpers/utils-helper.js'
import { ConfigLoader } from '@/config/config-loader.js'

const MAX_PARTS = 2

const t = (textKey, params = {}) => {
  if (!textKey.includes(':')) {
    return localeFunctions.vueTranslate(textKey, params)
  }

  const [key, rawParams] = textKey.split(':', MAX_PARTS)
  return localeFunctions.vueTranslate(key, internals.extractParams(rawParams))
}

const switchLocale = async newLocale => {
  await localeFunctions.ensureLocaleMessages(newLocale)
  useLocaleStore().set(newLocale)
  cookieHelper.set(LOCALE_COOKIE, newLocale, LOCALE_COOKIE_MAX_AGE_SECONDS)

  if (utilsH.isSsr()) {
    return
  }

  document.documentElement.lang = newLocale
}

const offeredLocales = () => ConfigLoader.find('locales', {})

const isMultilingual = () => Object.keys(offeredLocales()).length > 1

export const localeService = {
  getCurrentLocale: localeFunctions.currentLocale,
  offeredLocales,
  isMultilingual,
  setLocaleSource: localeFunctions.setLocaleSource,
  switchLocale,
  t,
}

const extractParams = params => {
  if (params === '') {
    flash.errorT('extract_params_empty')
    return {}
  }

  const parameterEntries = []
  for (const parameter of params.split('|')) {
    const [key, ...value] = parameter.split('=')
    const finalValue = value.join('=')

    if (finalValue === '') {
      flash.errorT('extract_params_missing_value', { key })
      continue
    }

    parameterEntries.push([key, finalValue])
  }

  return Object.fromEntries(parameterEntries)
}

export const internals = { extractParams }
