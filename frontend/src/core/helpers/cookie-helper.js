import { utilsH } from '@/core/helpers/utils-helper.js'

const has = name => {
  if (internals.isUnavailable()) {
    return false
  }

  return document.cookie.split('; ').some(cookie => cookie.startsWith(`${name}=`))
}

const read = () => {
  if (internals.isUnavailable()) {
    return ''
  }

  return document.cookie
}

const set = (name, value, maxAgeSeconds) => {
  if (internals.isUnavailable()) {
    return
  }

  // eslint-disable-next-line unicorn/no-document-cookie
  document.cookie = `${name}=${value}; path=/; max-age=${maxAgeSeconds}; samesite=lax`
}

export const cookieHelper = {
  has,
  read,
  set,
}

const isUnavailable = () => utilsH.isSsr() || globalThis.document === undefined

export const internals = {
  isUnavailable,
}
