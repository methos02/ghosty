import { describe, it, expect } from 'vitest'
import { visitorLocaleHelper } from '@/core/helpers/visitor-locale-helper.js'

describe('visitor-locale-helper', () => {
  describe('fromCookie', () => {
    it('reads the language chosen by the visitor among the other cookies', () => {
      expect(visitorLocaleHelper.fromCookie('ghosty_session=1; ghosty_locale=nl; theme=dark')).toBe('nl')
    })

    it('ignores a language the site does not offer', () => {
      expect(visitorLocaleHelper.fromCookie('ghosty_locale=de')).toBeUndefined()
    })

    it('finds nothing without any cookie', () => {
      expect(visitorLocaleHelper.fromCookie(undefined)).toBeUndefined()
    })
  })
})
