import { ref, readonly, inject, hasInjectionContext } from 'vue'
import { DEFAULT_LOCALE } from '@/constants/locale-constants.js'

export const LOCALE_STORE_KEY = Symbol('locale-store')

const state = {
  clientStore: undefined,
}

const localeStore = () => {
  const current = ref(DEFAULT_LOCALE)

  return {
    current: readonly(current),

    get: () => current.value,

    set: newLocale => {
      current.value = newLocale
    },

    serialize: () => ({ current: current.value }),

    hydrate: data => {
      if (!data) {
        return
      }
      current.value = data.current
    },
  }
}

export const createLocaleStore = () => localeStore()

export const setClientLocaleStore = store => {
  state.clientStore = store
}

export const useLocaleStore = () => {
  if (hasInjectionContext()) {
    return inject(LOCALE_STORE_KEY, state.clientStore)
  }

  return state.clientStore ?? createLocaleStore()
}
