import { describe, it, expect, afterEach } from 'vitest'
import { localeService } from '@/services/locale/locale-service.js'
import { cookieHelper } from '@/core/helpers/cookie-helper.js'

describe('locale-service', () => {
  afterEach(async () => {
    await localeService.switchLocale('fr')
  })

  describe('switchLocale', () => {
    it('translates the interface in the new language and remembers it', async () => {
      await localeService.switchLocale('nl')

      expect(localeService.getCurrentLocale()).toBe('nl')
      expect(localeService.t('header.login')).toBe('Inloggen')
      expect(document.documentElement.lang).toBe('nl')
      expect(cookieHelper.read()).toContain('ghosty_locale=nl')
    })
  })
})
