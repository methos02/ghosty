import { describe, it, expect, vi, afterEach } from 'vitest'
import { ConfigLoader } from '@/config/config-loader.js'
import { t } from '@/services/shortcuts/services-shortcut.js'
import { mount, flushPromises } from '@vue/test-utils'
import Toolbar from '@/views/parts/Toolbar.vue'
import { GenreRepository } from '@/apis/genres/repositories/genre-repository.js'
import { GenreDto } from '@/apis/genres/dtos/genre-dto.js'
import { NovelRepository } from '@/apis/novels/repositories/novel-repository.js'
import { NovelDto } from '@/apis/novels/dtos/novel-dto.js'
import { createNovelStore, NOVEL_STORE_KEY } from '@/core-vue/stores/novels/novel-store.js'
import {
  createNovelFilterStore,
  NOVEL_FILTER_STORE_KEY,
} from '@/core-vue/stores/novels/novel-filter-store.js'
import { novelSeeder } from '&/utils/seeders/novel-seeder.js'
import { controllerSuccess } from '&/utils/helpers/controller-response.js'
import { genreSeeder } from '&/utils/seeders/genre-seeder.js'
import { localeFunctions } from '@/services/locale/src/locale-functions.js'
import { locales } from '@/config/locale-config.js'
import { createLocaleStore, LOCALE_STORE_KEY } from '@/services/locale/src/locale-store.js'

describe('Toolbar.vue', () => {
  afterEach(() => {
    ConfigLoader.set('locales', locales)
    localeFunctions.setLocaleSource(undefined)
    vi.clearAllMocks()
  })

  describe('green bar', () => {
    it('carries the only two gestures of the site', () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })

      const labels = wrapper.findAll('.toolbar__mode').map(mode => mode.text())
      expect(labels).toEqual([t('toolbar.new_novel'), t('toolbar.read_continue')])
    })

    it('switches to novel writing when clicking « Nouveau »', async () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })

      const [newMode] = wrapper.findAll('.toolbar__mode')
      await newMode.trigger('click')

      expect(wrapper.emitted('update:mode')).toEqual([['create']])
    })

    it('highlights the reading mode based on the model', () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })

      const readMode = wrapper.findAll('.toolbar__mode')[1]
      expect(readMode.classes()).toContain('toolbar__mode--active')
    })
  })

  describe('filters', () => {
    it('hides sorting and genre while writing, they only concern a grid', async () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      expect(wrapper.findAll('.toolbar__side')).toHaveLength(2)

      await wrapper.setProps({ mode: 'create' })

      expect(wrapper.findAll('.toolbar__side')).toHaveLength(0)
    })
  })

  describe('sort placeholder', () => {
    it('shows the sort as disabled, no support count exists to rank on yet', () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })

      const sort = wrapper.find('.toolbar__dropdown--disabled')
      expect(sort.text()).toBe(t('toolbar.sort_top'))
      expect(sort.attributes('disabled')).toBeDefined()
    })
  })

  describe('genre dropdown', () => {
    it('offers the genres the api knows, preceded by « Tous »', async () => {
      const genresApi = genreSeeder.getGenresApi(2)
      const genres = GenreDto.fromList(genresApi)
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(controllerSuccess({ data: genresApi }))
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      await flushPromises()

      const labels = wrapper
        .findAll('.dropdown-item:not(.dropdown-item--language)')
        .map(item => item.text())
      expect(labels).toEqual([t('toolbar.all_genres'), ...genres.map(genre => genre.label)])
    })

    it('filters the novels on the picked genre', async () => {
      const genresApi = genreSeeder.getGenresApi(2)
      const genres = GenreDto.fromList(genresApi)
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(controllerSuccess({ data: genresApi }))
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const store = createNovelFilterStore()
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: store,
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      await flushPromises()

      const [, pickedGenre] = genres
      const genre = wrapper
        .findAll('.dropdown-item')
        .find(item => item.text() === pickedGenre.label)
      await genre.trigger('click')
      await flushPromises()

      expect(store.genreId.value).toBe(pickedGenre.id)
      expect(NovelRepository.list).toHaveBeenCalledWith({
        params: NovelDto.toListParams({
          page: 1,
          search: '',
          genreId: pickedGenre.id,
          language: 'fr',
        }),
      })
    })
  })

  describe('language dropdown', () => {
    it('offers the languages of the app', async () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      await flushPromises()

      const labels = wrapper.findAll('.dropdown-item--language').map(item => item.text())
      expect(labels).toEqual(Object.values(locales).map(language => language.name))
    })

    it('filters the novels on the picked language', async () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const store = createNovelFilterStore()
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: store,
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      await flushPromises()

      const dutch = wrapper
        .findAll('.dropdown-item--language')
        .find(item => item.text() === locales.nl.name)
      await dutch.trigger('click')
      await flushPromises()

      expect(store.language.value).toBe('nl')
      expect(NovelRepository.list).toHaveBeenCalledWith({
        params: NovelDto.toListParams({ page: 1, search: '', language: 'nl' }),
      })
    })

    it('shows the novels of the new language when the interface switches language', async () => {
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      vi.spyOn(NovelRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: novelSeeder.getListApi(1) }),
      )
      const filterStore = createNovelFilterStore()
      const localeStore = createLocaleStore()
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: filterStore,
            [NOVEL_STORE_KEY]: createNovelStore(),
            [LOCALE_STORE_KEY]: localeStore,
          },
        },
      })
      await flushPromises()
      filterStore.setLanguage('fr')
      localeFunctions.setLocaleSource(() => 'nl')

      localeStore.set('nl')
      await flushPromises()

      expect(filterStore.language.value).toBeUndefined()
      expect(wrapper.find('.toolbar__dropdown--language').text()).toBe('NL')
      expect(NovelRepository.list).toHaveBeenCalledWith({
        params: NovelDto.toListParams({ page: 1, search: '', language: 'nl' }),
      })
    })

    it('stays hidden when the app offers a single language', async () => {
      ConfigLoader.set('locales', { fr: locales.fr })
      vi.spyOn(GenreRepository, 'list').mockResolvedValue(
        controllerSuccess({ data: genreSeeder.getGenresApi(2) }),
      )
      const wrapper = mount(Toolbar, {
        props: { mode: 'read' },
        global: {
          provide: {
            [NOVEL_FILTER_STORE_KEY]: createNovelFilterStore(),
            [NOVEL_STORE_KEY]: createNovelStore(),
          },
        },
      })
      await flushPromises()

      expect(wrapper.find('.toolbar__language').exists()).toBe(false)
    })
  })
})
