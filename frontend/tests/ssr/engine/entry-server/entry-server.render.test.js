import { describe, it, expect, vi, afterEach } from 'vitest'
import { render } from '@/ssr/engine/entry-server.js'
import { NovelRepository } from '@/apis/novels/repositories/novel-repository.js'
import { NovelDto } from '@/apis/novels/dtos/novel-dto.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { novelSeeder } from '&/utils/seeders/novel-seeder.js'
import { controllerSuccess, controllerError } from '&/utils/helpers/controller-response.js'

describe('entry-server', () => {
  describe('render', () => {
    afterEach(() => {
      vi.clearAllMocks()
    })

    it('sends the browser the state of the stores preloaded for the page', async () => {
      const novelApi = novelSeeder.getNovelApi()
      vi.spyOn(NovelRepository, 'getBySlug').mockResolvedValue(
        controllerSuccess({ data: novelApi }),
      )

      const rendered = await render(`/novels/${novelApi.slug}`)

      expect(rendered.state.novel.selectedNovel).toEqual(NovelDto.fromShow(novelApi))
    })

    it('answers with the status code of the prepared page', async () => {
      vi.spyOn(NovelRepository, 'getBySlug').mockResolvedValue(controllerError(STATUS.NOT_FOUND))

      const rendered = await render(`/novels/${novelSeeder.getNovelApi().slug}`)

      expect(rendered.statusCode).toBe(STATUS.NOT_FOUND)
    })

    it('renders the page in the language negotiated for the visitor', async () => {
      const rendered = await render('/', { locale: 'nl' })

      expect(rendered.html).toContain('Inloggen')
      expect(rendered.html).not.toContain('Connexion')
      expect(rendered.state.locale.current).toBe('nl')
    })

    it('titles the page in the language of the visitor', async () => {
      const template = '<html><head></head><body><!--app-html--><!--ssr-state--></body></html>'

      const rendered = await render('/', { locale: 'nl', template })

      expect(rendered.page).toContain('<html lang="nl">')
      expect(rendered.page).toContain('<title>Welkom op GHOSTY,</title>')
    })

    it('does not leak the novel of a previous visitor into the next render', async () => {
      const novelApi = novelSeeder.getNovelApi()
      vi.spyOn(NovelRepository, 'getBySlug').mockResolvedValue(
        controllerSuccess({ data: novelApi }),
      )
      await render(`/novels/${novelApi.slug}`)

      const rendered = await render('/')

      expect(rendered.state.novel.selectedNovel).toBeUndefined()
    })
  })
})
