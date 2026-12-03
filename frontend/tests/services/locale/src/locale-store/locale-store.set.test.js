import { describe, it, expect } from 'vitest'
import { createLocaleStore } from '@/services/locale/src/locale-store.js'

describe('locale-store', () => {
  describe('set', () => {
    it('exposes the new language through its readonly reactive value', () => {
      const store = createLocaleStore()

      store.set('nl')

      expect(store.current.value).toBe('nl')
    })
  })
})
