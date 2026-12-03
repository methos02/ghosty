import { describe, it, expect, afterEach } from 'vitest'
import { localeFunctions } from '@/services/locale/src/locale-functions.js'

describe('locale-functions', () => {
  afterEach(() => {
    localeFunctions.setLocaleSource(undefined)
  })

  describe('vueTranslate', () => {
    it('translates in the language of the request without changing the one of the other requests', async () => {
      await localeFunctions.ensureLocaleMessages('nl')
      localeFunctions.setLocaleSource(() => 'nl')

      expect(localeFunctions.vueTranslate('header.login')).toBe('Inloggen')
      expect(localeFunctions.getTranslater().global.locale.value).toBe('fr')
    })
  })
})
