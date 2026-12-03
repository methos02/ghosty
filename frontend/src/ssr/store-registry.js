import { createAuthStore, AUTH_STORE_KEY } from '@/services/auth/src/auth-store.js'
import { createLocaleStore, LOCALE_STORE_KEY } from '@/services/locale/src/locale-store.js'
import { createNovelStore, NOVEL_STORE_KEY } from '@/core-vue/stores/novels/novel-store.js'
import { createChapterStore, CHAPTER_STORE_KEY } from '@/core-vue/stores/chapters/chapter-store.js'
import { createReadingStore, READING_STORE_KEY } from '@/core-vue/stores/chapters/reading-store.js'
import { createTreeStore, TREE_STORE_KEY } from '@/core-vue/stores/chapters/tree-store.js'
import {
  createReadingSettingsStore,
  READING_SETTINGS_STORE_KEY,
} from '@/core-vue/stores/chapters/reading-settings-store.js'
import { createProfileStore, PROFILE_STORE_KEY } from '@/core-vue/stores/users/profile-store.js'
import {
  createNovelFilterStore,
  NOVEL_FILTER_STORE_KEY,
} from '@/core-vue/stores/novels/novel-filter-store.js'

const STORE_ENTRIES = [
  {
    name: 'auth',
    key: AUTH_STORE_KEY,
    create: createAuthStore,
  },
  {
    name: 'locale',
    key: LOCALE_STORE_KEY,
    create: createLocaleStore,
  },
  {
    name: 'novel',
    key: NOVEL_STORE_KEY,
    create: createNovelStore,
  },
  {
    name: 'chapter',
    key: CHAPTER_STORE_KEY,
    create: createChapterStore,
  },
  {
    name: 'reading',
    key: READING_STORE_KEY,
    create: createReadingStore,
  },
  {
    name: 'tree',
    key: TREE_STORE_KEY,
    create: createTreeStore,
  },
  {
    name: 'readingSettings',
    key: READING_SETTINGS_STORE_KEY,
    create: createReadingSettingsStore,
  },
  {
    name: 'filter',
    key: NOVEL_FILTER_STORE_KEY,
    create: createNovelFilterStore,
  },
  {
    name: 'profile',
    key: PROFILE_STORE_KEY,
    create: createProfileStore,
  },
]

const createStores = () =>
  Object.fromEntries(STORE_ENTRIES.map(entry => [entry.name, entry.create()]))

const hydrateStores = (stores, snapshot) => {
  if (!snapshot) {
    return
  }

  for (const entry of STORE_ENTRIES) {
    stores[entry.name].hydrate(snapshot[entry.name])
  }
}

const provideStores = (app, stores) => {
  for (const entry of STORE_ENTRIES) {
    app.provide(entry.key, stores[entry.name])
  }
}

const serializeStores = stores =>
  Object.fromEntries(STORE_ENTRIES.map(entry => [entry.name, stores[entry.name].serialize()]))

export const storeRegistry = {
  createStores,
  hydrateStores,
  provideStores,
  serializeStores,
}
