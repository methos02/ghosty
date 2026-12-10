import { AsyncLocalStorage } from 'node:async_hooks'
import { visitorLocaleHelper } from '@/core/helpers/visitor-locale-helper.js'
import { LOCALE_COOKIE, LOCALE_COOKIE_MAX_AGE_SECONDS } from '@/constants/locale-constants.js'

const MILLISECONDS_PER_SECOND = 1000

const storage = new AsyncLocalStorage()

const negotiate = (req, response) => {
  const cookie = req.headers.cookie
  const locale = visitorLocaleHelper.resolve({
    cookie,
    acceptLanguage: req.headers['accept-language'],
  })

  if (visitorLocaleHelper.fromCookie(cookie) === undefined) {
    response.cookie(LOCALE_COOKIE, locale, {
      maxAge: LOCALE_COOKIE_MAX_AGE_SECONDS * MILLISECONDS_PER_SECOND,
      sameSite: 'lax',
      path: '/',
    })
  }

  return locale
}

const run = (locale, callback) => storage.run(locale, callback)

const current = () => storage.getStore()

export const requestLocale = {
  negotiate,
  run,
  current,
}
