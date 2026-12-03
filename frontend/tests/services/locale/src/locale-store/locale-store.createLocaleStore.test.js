import { describe, it, expect } from 'vitest'
import { createLocaleStore } from '@/services/locale/src/locale-store.js'

describe('locale-store', () => {
  describe('createLocaleStore', () => {
    it('isolates each instance so the language of a request never leaks into another', () => {
      const firstStore = createLocaleStore()
      const secondStore = createLocaleStore()

      firstStore.set('nl')

      expect(secondStore.get()).toBe('fr')
    })
  })
})
