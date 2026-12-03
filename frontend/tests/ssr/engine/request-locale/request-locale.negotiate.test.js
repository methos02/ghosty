import { describe, it, expect, vi } from 'vitest'
import { requestLocale } from '@/ssr/engine/request-locale.js'

const buildRequest = ({ cookie, acceptLanguage }) => ({
  headers: { cookie, 'accept-language': acceptLanguage },
})

describe('request-locale', () => {
  describe('negotiate', () => {
    it('remembers the language of the browser on a first visit', () => {
      const response = { cookie: vi.fn() }

      const locale = requestLocale.negotiate(buildRequest({ acceptLanguage: 'nl-BE' }), response)

      expect(locale).toBe('nl')
      expect(response.cookie).toHaveBeenCalledWith(
        'ghosty_locale',
        'nl',
        expect.objectContaining({ path: '/', sameSite: 'lax' }),
      )
    })

    it('keeps the language already chosen without writing the cookie again', () => {
      const response = { cookie: vi.fn() }

      const locale = requestLocale.negotiate(
        buildRequest({ cookie: 'ghosty_locale=fr', acceptLanguage: 'nl-BE' }),
        response,
      )

      expect(locale).toBe('fr')
      expect(response.cookie).not.toHaveBeenCalled()
    })
  })
})
