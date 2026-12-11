import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'

import fs from 'node:fs'
import path from 'node:path'

import { releaseHelper } from '@/core/helpers/release-helper.js'

describe('release-helper', () => {
  let existsSpy
  let readFileSpy
  let resolveSpy

  beforeEach(() => {
    existsSpy = vi.spyOn(fs, 'existsSync')
    readFileSpy = vi.spyOn(fs, 'readFileSync')
    resolveSpy = vi.spyOn(path, 'resolve').mockImplementation((...parts) => parts.join('/'))
  })

  afterEach(() => {
    vi.unstubAllEnvs()
    existsSpy.mockRestore()
    readFileSpy.mockRestore()
    resolveSpy.mockRestore()
  })

  describe('version', () => {
    it('returns the version given by the deployment environment first', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '1.4.0-main.abc1234')
      existsSpy.mockReturnValue(true)
      readFileSpy.mockReturnValue('1.3.0\n')

      expect(releaseHelper.version('/app/frontend')).toBe('1.4.0-main.abc1234')
    })

    it('returns the deployed version file content when no environment version is set', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '')
      existsSpy.mockReturnValue(true)
      readFileSpy.mockReturnValue('1.3.0-feature.def5678\n')

      expect(releaseHelper.version('/app/frontend')).toBe('1.3.0-feature.def5678')
      expect(readFileSpy).toHaveBeenCalledWith('/app/frontend/../.deployed-version', 'utf8')
    })

    it('falls back to the package.json version when nothing was deployed', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '')
      existsSpy.mockReturnValue(false)
      readFileSpy.mockReturnValue(JSON.stringify({ version: '1.0.0' }))

      expect(releaseHelper.version('/app/frontend')).toBe('1.0.0')
      expect(readFileSpy).toHaveBeenCalledWith('/app/frontend/package.json', 'utf8')
    })
  })
})
