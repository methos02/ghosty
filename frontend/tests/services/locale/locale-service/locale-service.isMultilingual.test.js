import { describe, it, expect, afterEach } from 'vitest'
import { ConfigLoader } from '@/config/config-loader.js'
import { locales } from '@/config/locale-config.js'
import { localeService } from '@/services/locale/locale-service.js'

describe('locale-service', () => {
  afterEach(() => {
    ConfigLoader.set('locales', locales)
  })

  describe('isMultilingual', () => {
    it('answers yes when the app offers several languages', () => {
      ConfigLoader.set('locales', locales)

      expect(localeService.isMultilingual()).toBe(true)
    })

    it('answers no when the app offers a single language', () => {
      ConfigLoader.set('locales', { fr: locales.fr })

      expect(localeService.isMultilingual()).toBe(false)
    })
  })
})
