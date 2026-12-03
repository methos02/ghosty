import { describe, it, expect } from 'vitest'
import { visitorLocaleHelper } from '@/core/helpers/visitor-locale-helper.js'

describe('visitor-locale-helper', () => {
  describe('resolve', () => {
    it('prefers the language chosen by the visitor over the one of the browser', () => {
      expect(visitorLocaleHelper.resolve({ cookie: 'ghosty_locale=fr', acceptLanguage: 'nl-BE' })).toBe('fr')
    })

    it('follows the browser on a first visit', () => {
      expect(visitorLocaleHelper.resolve({ cookie: undefined, acceptLanguage: 'nl-BE,nl;q=0.9' })).toBe('nl')
    })

    it('falls back to french when nothing tells the language', () => {
      expect(visitorLocaleHelper.resolve()).toBe('fr')
    })
  })
})
