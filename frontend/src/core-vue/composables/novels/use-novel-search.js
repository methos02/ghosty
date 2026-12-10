import { NovelController } from '@/apis/novels/controllers/novel-controller.js'
import { useNovelStore } from '@/core-vue/stores/novels/novel-store.js'
import { useNovelFilterStore } from '@/core-vue/stores/novels/novel-filter-store.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { ajaxHelper } from '@/core/helpers/ajax-helper.js'
import { locale } from '@/services/shortcuts/services-shortcut.js'

export const useNovelSearch = () => {
  const novelStore = useNovelStore()
  const filterStore = useNovelFilterStore()

  const load = async page => {
    const language = filterStore.language.value ?? locale.current()

    const response = await NovelController.list({
      page,
      search: filterStore.search.value,
      genreId: filterStore.genreId.value,
      language,
    })

    if (!ajaxHelper.isSuccess(response.status)) {
      return response
    }

    novelStore.addNovels(response.novels)
    novelStore.setPagination(response.pagination)

    return response
  }

  const restart = async () => {
    novelStore.reset()

    return await load(1)
  }

  const search = async term => {
    filterStore.setSearch(term)

    return await restart()
  }

  const filterByGenre = async genreId => {
    filterStore.setGenreId(genreId)

    return await restart()
  }

  const filterByLanguage = async language => {
    filterStore.setLanguage(language)

    return await restart()
  }

  const followInterfaceLanguage = async () => {
    filterStore.followInterfaceLanguage()

    return await restart()
  }

  const loadMore = async () => {
    if (!novelStore.hasMore()) {
      return { status: STATUS.SUCCESS }
    }

    return await load(novelStore.pagination.value.nextPage)
  }

  return {
    novelSearch: {
      search,
      filterByGenre,
      filterByLanguage,
      followInterfaceLanguage,
      loadMore,
      restart,
    },
  }
}
