import { describe, it, expect, afterEach } from 'vitest'
import { ConfigLoader } from '@/config/config-loader.js'
import { locales } from '@/config/locale-config.js'
import { localeService } from '@/services/locale/locale-service.js'

describe('locale-service', () => {
  afterEach(() => {
    ConfigLoader.set('locales', locales)
  })

  describe('offeredLocales', () => {
    it('describes the languages of the app, named in their own language', () => {
      ConfigLoader.set('locales', { fr: locales.fr })

      expect(localeService.offeredLocales()).toEqual({ fr: { name: 'Français', short: 'FR' } })
    })
  })
})
