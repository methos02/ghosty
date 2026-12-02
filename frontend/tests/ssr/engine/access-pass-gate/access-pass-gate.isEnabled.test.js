import { describe, it, expect } from 'vitest'
import { accessPassGate } from '@/ssr/engine/access-pass-gate.js'

describe('access-pass-gate', () => {
  describe('isEnabled', () => {
    it('guards the site when the environment is reserved to admins', () => {
      expect(accessPassGate.isEnabled({ GHOSTY_ADMINS_ONLY: 'true' })).toBe(true)
    })

    it('leaves the site open when the variable is off', () => {
      expect(accessPassGate.isEnabled({ GHOSTY_ADMINS_ONLY: 'false' })).toBe(false)
    })

    it('leaves the site open when the variable is missing', () => {
      expect(accessPassGate.isEnabled({})).toBe(false)
    })
  })
})
