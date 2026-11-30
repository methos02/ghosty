import { describe, it, expect, afterEach } from 'vitest'
import { app } from '@/config/app-config.js'
import { releaseFunctions } from '@/services/release/src/release-functions.js'
import { releaseStore } from '@/services/release/src/release-store.js'

describe('release-functions', () => {
  afterEach(() => {
    releaseStore.reset()
  })

  describe('watchHeaders', () => {
    it('marks the front outdated when the server announces another version', () => {
      releaseFunctions.watchHeaders(new Headers({ 'X-App-Version': `${app.version}-next` }))

      expect(releaseStore.isOutdated()).toBe(true)
    })

    it('keeps the front current when the server announces the same version', () => {
      releaseFunctions.watchHeaders(new Headers({ 'X-App-Version': app.version }))

      expect(releaseStore.isOutdated()).toBe(false)
    })

    it('keeps the front current when the server announces no version', () => {
      releaseFunctions.watchHeaders(new Headers())

      expect(releaseStore.isOutdated()).toBe(false)
    })
  })
})
