import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'

import fs from 'node:fs'
import { localeHelper } from '@/core/helpers/locale-helper.js'

describe('locale-helper', () => {
  let readdirSpy
  let readFileSpy

  beforeEach(() => {
    readdirSpy = vi.spyOn(fs, 'readdirSync')
    readFileSpy = vi.spyOn(fs, 'readFileSync')
  })

  afterEach(() => {
    readdirSpy.mockRestore()
    readFileSpy.mockRestore()
  })

  describe('loadLocaleFiles', () => {
    it('should load a single JSON file from directory', () => {
      readdirSpy.mockReturnValue([{ name: 'app-fr.json', isDirectory: () => false }])
      readFileSpy.mockReturnValue(JSON.stringify({ app: { title: 'Mon App' } }))

      const result = localeHelper.loadLocaleFiles('/locales/fr')

      expect(result).toEqual({ app: { title: 'Mon App' } })
    })

    it('should merge multiple JSON files', () => {
      readdirSpy.mockReturnValue([
        { name: 'app-fr.json', isDirectory: () => false },
        { name: 'common-fr.json', isDirectory: () => false },
      ])
      readFileSpy
        .mockReturnValueOnce(JSON.stringify({ app: { title: 'Mon App' } }))
        .mockReturnValueOnce(JSON.stringify({ common: { save: 'Sauvegarder' } }))

      const result = localeHelper.loadLocaleFiles('/locales/fr')

      expect(result).toEqual({
        app: { title: 'Mon App' },
        common: { save: 'Sauvegarder' },
      })
    })

    it('should scan subdirectories recursively', () => {
      readdirSpy
        .mockReturnValueOnce([{ name: 'subdir', isDirectory: () => true }])
        .mockReturnValueOnce([{ name: 'nested.json', isDirectory: () => false }])
      readFileSpy.mockReturnValue(JSON.stringify({ nested: { key: 'value' } }))

      const result = localeHelper.loadLocaleFiles('/locales/fr')

      expect(result).toEqual({ nested: { key: 'value' } })
    })

    it('should skip non-json files', () => {
      readdirSpy.mockReturnValue([
        { name: 'readme.txt', isDirectory: () => false },
        { name: 'app-fr.json', isDirectory: () => false },
      ])
      readFileSpy.mockReturnValue(JSON.stringify({ key: 'value' }))

      const result = localeHelper.loadLocaleFiles('/locales/fr')

      expect(result).toEqual({ key: 'value' })
      expect(readFileSpy).toHaveBeenCalledTimes(1)
    })

    it('should return empty object for empty directory', () => {
      readdirSpy.mockReturnValue([])

      const result = localeHelper.loadLocaleFiles('/locales/fr')

      expect(result).toEqual({})
    })
  })
})
