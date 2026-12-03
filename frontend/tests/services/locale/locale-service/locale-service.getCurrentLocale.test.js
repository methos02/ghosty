import { describe, it, expect, afterEach } from 'vitest'
import { localeService } from '@/services/locale/locale-service.js'
import { localeFunctions } from '@/services/locale/src/locale-functions.js'

describe('locale-service', () => {
  afterEach(() => {
    localeFunctions.setLocaleSource(undefined)
  })

  describe('getCurrentLocale', () => {
    it('returns the language active in the browser', () => {
      expect(localeService.getCurrentLocale()).toBe('fr')
    })

    it('returns the language of the request being rendered on the server', () => {
      localeFunctions.setLocaleSource(() => 'nl')

      expect(localeService.getCurrentLocale()).toBe('nl')
    })
  })
})
