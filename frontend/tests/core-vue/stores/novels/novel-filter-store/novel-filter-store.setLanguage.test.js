import { describe, it, expect } from 'vitest'
import { createNovelFilterStore } from '@/core-vue/stores/novels/novel-filter-store.js'

describe('novel-filter-store', () => {
  describe('setLanguage', () => {
    it('keeps the language apart from the genre and the term', () => {
      const store = createNovelFilterStore()

      store.setGenreId(3)
      store.setLanguage('nl')

      expect(store.serialize()).toEqual({ search: '', genreId: 3, language: 'nl' })
    })
  })
})
