import { describe, it, expect } from 'vitest'
import { visitorLocaleHelper } from '@/core/helpers/visitor-locale-helper.js'

describe('visitor-locale-helper', () => {
  describe('fromAcceptLanguage', () => {
    it('keeps the first offered language of the browser, whatever its region', () => {
      expect(visitorLocaleHelper.fromAcceptLanguage('de-DE,nl-BE;q=0.9,fr;q=0.8')).toBe('nl')
    })

    it('finds nothing when the browser asks only for languages the site does not offer', () => {
      expect(visitorLocaleHelper.fromAcceptLanguage('en-US,de;q=0.9')).toBeUndefined()
    })
  })
})
