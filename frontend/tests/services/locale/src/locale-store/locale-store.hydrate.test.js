import { describe, it, expect } from 'vitest'
import { createLocaleStore } from '@/services/locale/src/locale-store.js'

describe('locale-store', () => {
  describe('hydrate', () => {
    it('starts the browser in the language the server rendered the page in', () => {
      const serverStore = createLocaleStore()
      const clientStore = createLocaleStore()

      serverStore.set('nl')
      clientStore.hydrate(serverStore.serialize())

      expect(clientStore.get()).toBe('nl')
    })
  })
})
