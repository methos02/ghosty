import { ref, readonly, inject } from 'vue'

export const NOVEL_FILTER_STORE_KEY = Symbol('novel-filter-store')

const novelFilterStore = () => {
  const search = ref('')
  const genreId = ref()
  const language = ref()

  const setSearch = value => {
    search.value = value
  }

  const setGenreId = value => {
    genreId.value = value
  }

  const setLanguage = value => {
    language.value = value
  }

  const followInterfaceLanguage = () => {
    language.value = undefined
  }

  const serialize = () => ({
    search: search.value,
    genreId: genreId.value,
    language: language.value,
  })

  const hydrate = data => {
    if (!data) {
      return
    }
    search.value = data.search ?? ''
    genreId.value = data.genreId
    language.value = data.language
  }

  return {
    search: readonly(search),
    genreId: readonly(genreId),
    language: readonly(language),
    setSearch,
    setGenreId,
    setLanguage,
    followInterfaceLanguage,
    serialize,
    hydrate,
  }
}

export const createNovelFilterStore = () => novelFilterStore()

export const useNovelFilterStore = () => inject(NOVEL_FILTER_STORE_KEY)
