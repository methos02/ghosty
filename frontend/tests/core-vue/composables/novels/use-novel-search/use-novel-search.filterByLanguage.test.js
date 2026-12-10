import { describe, it, expect, vi, afterEach } from 'vitest'
import { ConfigLoader } from '@/config/config-loader.js'
import { locales } from '@/config/locale-config.js'
import { mount } from '@vue/test-utils'
import { useNovelSearch } from '@/core-vue/composables/novels/use-novel-search.js'
import { createNovelStore, NOVEL_STORE_KEY } from '@/core-vue/stores/novels/novel-store.js'
import {
  createNovelFilterStore,
  NOVEL_FILTER_STORE_KEY,
} from '@/core-vue/stores/novels/novel-filter-store.js'
import { NovelController } from '@/apis/novels/controllers/novel-controller.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { novelSeeder } from '&/utils/seeders/novel-seeder.js'
import { paginationSeeder } from '&/utils/seeders/pagination-seeder.js'

describe('use-novel-search', () => {
  afterEach(() => {
    ConfigLoader.set('locales', locales)
    vi.clearAllMocks()
  })

  describe('filterByLanguage', () => {
    it('keeps the current genre and restarts on the first page', async () => {
      const list = vi.spyOn(NovelController, 'list').mockResolvedValue({
        status: STATUS.SUCCESS,
        novels: novelSeeder.getNovels(2),
        pagination: paginationSeeder.getPagination(),
      })
      const novelStore = createNovelStore()
      const filterStore = createNovelFilterStore()
      let composable
      mount(
        {
          template: '<div />',
          setup() {
            composable = useNovelSearch()
            return {}
          },
        },
        {
          global: {
            provide: { [NOVEL_STORE_KEY]: novelStore, [NOVEL_FILTER_STORE_KEY]: filterStore },
          },
        },
      )
      filterStore.setGenreId(7)

      await composable.novelSearch.filterByLanguage('nl')

      expect(list).toHaveBeenCalledWith({ page: 1, search: '', genreId: 7, language: 'nl' })
      expect(filterStore.language.value).toBe('nl')
    })

    it('only lists the novels of the single language the app offers', async () => {
      ConfigLoader.set('locales', { fr: locales.fr })
      const list = vi.spyOn(NovelController, 'list').mockResolvedValue({
        status: STATUS.SUCCESS,
        novels: novelSeeder.getNovels(2),
        pagination: paginationSeeder.getPagination(),
      })
      const novelStore = createNovelStore()
      const filterStore = createNovelFilterStore()
      let composable
      mount(
        {
          template: '<div />',
          setup() {
            composable = useNovelSearch()
            return {}
          },
        },
        {
          global: {
            provide: { [NOVEL_STORE_KEY]: novelStore, [NOVEL_FILTER_STORE_KEY]: filterStore },
          },
        },
      )

      await composable.novelSearch.restart()

      expect(list).toHaveBeenCalledWith({ page: 1, search: '', genreId: undefined, language: 'fr' })
    })
  })
})
