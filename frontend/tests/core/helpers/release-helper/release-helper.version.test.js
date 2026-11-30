import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'

import fs from 'node:fs'
import path from 'node:path'

vi.mock('node:fs', async () => (await import('&/utils/mocks/fs-mock.js')).createFsMock())
vi.mock('node:path', async () => (await import('&/utils/mocks/path-mock.js')).createPathMock())

import { releaseHelper } from '@/core/helpers/release-helper.js'

describe('release-helper', () => {
  beforeEach(() => {
    path.resolve.mockImplementation((...parts) => parts.join('/'))
  })

  afterEach(() => {
    vi.unstubAllEnvs()
    vi.clearAllMocks()
  })

  describe('version', () => {
    it('returns the version given by the deployment environment first', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '1.4.0-main.abc1234')
      fs.existsSync.mockReturnValue(true)
      fs.readFileSync.mockReturnValue('1.3.0\n')

      expect(releaseHelper.version('/app/frontend')).toBe('1.4.0-main.abc1234')
    })

    it('returns the deployed version file content when no environment version is set', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '')
      fs.existsSync.mockReturnValue(true)
      fs.readFileSync.mockReturnValue('1.3.0-feature.def5678\n')

      expect(releaseHelper.version('/app/frontend')).toBe('1.3.0-feature.def5678')
      expect(fs.readFileSync).toHaveBeenCalledWith('/app/frontend/../.deployed-version', 'utf8')
    })

    it('falls back to the package.json version when nothing was deployed', () => {
      vi.stubEnv('GHOSTY_APP_VERSION', '')
      fs.existsSync.mockReturnValue(false)
      fs.readFileSync.mockReturnValue(JSON.stringify({ version: '1.0.0' }))

      expect(releaseHelper.version('/app/frontend')).toBe('1.0.0')
      expect(fs.readFileSync).toHaveBeenCalledWith('/app/frontend/package.json', 'utf8')
    })
  })
})
