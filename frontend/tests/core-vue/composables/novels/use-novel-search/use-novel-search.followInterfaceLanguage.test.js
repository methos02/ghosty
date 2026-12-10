import { describe, it, expect, vi, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { useNovelSearch } from '@/core-vue/composables/novels/use-novel-search.js'
import { createNovelStore, NOVEL_STORE_KEY } from '@/core-vue/stores/novels/novel-store.js'
import {
  createNovelFilterStore,
  NOVEL_FILTER_STORE_KEY,
} from '@/core-vue/stores/novels/novel-filter-store.js'
import { NovelController } from '@/apis/novels/controllers/novel-controller.js'
import { localeFunctions } from '@/services/locale/src/locale-functions.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { novelSeeder } from '&/utils/seeders/novel-seeder.js'
import { paginationSeeder } from '&/utils/seeders/pagination-seeder.js'

describe('use-novel-search', () => {
  afterEach(() => {
    localeFunctions.setLocaleSource(undefined)
    vi.clearAllMocks()
  })

  describe('followInterfaceLanguage', () => {
    it('drops the language picked in the toolbar for the one of the interface', async () => {
      localeFunctions.setLocaleSource(() => 'nl')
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
      filterStore.setLanguage('fr')

      await composable.novelSearch.followInterfaceLanguage()

      expect(filterStore.language.value).toBeUndefined()
      expect(list).toHaveBeenCalledWith({ page: 1, search: '', genreId: undefined, language: 'nl' })
    })
  })
})
