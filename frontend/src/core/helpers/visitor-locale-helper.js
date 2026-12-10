import { DEFAULT_LOCALE, locales } from '@/config/locale-config.js'
import { LOCALE_COOKIE } from '@/constants/locale-constants.js'

const fromCookie = cookieHeader => {
  return (cookieHeader ?? '')
    .split(';')
    .map(cookie => cookie.trim().split('='))
    .filter(([name]) => name === LOCALE_COOKIE)
    .map(([, value]) => value)
    .find(locale => internals.isOffered(locale))
}

const fromAcceptLanguage = acceptLanguage => {
  return (acceptLanguage ?? '')
    .split(',')
    .map(language => language.split(';', 1)[0].trim().split('-', 1)[0].toLowerCase())
    .find(locale => internals.isOffered(locale))
}

const resolve = ({ cookie, acceptLanguage } = {}) => {
  return (
    visitorLocaleHelper.fromCookie(cookie)
    ?? visitorLocaleHelper.fromAcceptLanguage(acceptLanguage)
    ?? DEFAULT_LOCALE
  )
}

export const visitorLocaleHelper = {
  fromCookie,
  fromAcceptLanguage,
  resolve,
}

const isOffered = locale => Object.hasOwn(locales, locale)

export const internals = {
  isOffered,
}
