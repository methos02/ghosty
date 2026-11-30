import { describe, it, expect, afterEach } from 'vitest'
import { releaseStore, useReleaseStore } from '@/services/release/src/release-store.js'

describe('release-store', () => {
  afterEach(() => {
    releaseStore.reset()
  })

  describe('markOutdated', () => {
    it('flags the running front as outdated', () => {
      releaseStore.markOutdated()

      expect(releaseStore.isOutdated()).toBe(true)
      expect(useReleaseStore().outdated.value).toBe(true)
    })
  })
})
