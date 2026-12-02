import { describe, it, expect, vi } from 'vitest'
import { accessPassGate } from '@/ssr/engine/access-pass-gate.js'
import { STATUS } from '@/constants/ajax-constants.js'

const buildRequest = ({ path, originalUrl, cookie }) => ({
  path,
  originalUrl,
  headers: { cookie },
})

describe('access-pass-gate', () => {
  describe('redirectWithoutPass', () => {
    it('sends a visitor without the dev pass to the admin portal with the requested address', () => {
      const response = { redirect: vi.fn() }
      const next = vi.fn()

      accessPassGate.redirectWithoutPass(
        buildRequest({
          path: '/novels/the-ghost',
          originalUrl: '/novels/the-ghost?tab=covers',
          cookie: 'locale=fr',
        }),
        response,
        next,
      )

      expect(response.redirect).toHaveBeenCalledWith(
        STATUS.FOUND,
        '/portail?redirect=%2Fnovels%2Fthe-ghost%3Ftab%3Dcovers',
      )
      expect(next).not.toHaveBeenCalled()
    })

    it('sends a visitor without any cookie to the admin portal', () => {
      const response = { redirect: vi.fn() }

      accessPassGate.redirectWithoutPass(
        buildRequest({ path: '/', originalUrl: '/', cookie: undefined }),
        response,
        vi.fn(),
      )

      expect(response.redirect).toHaveBeenCalledWith(STATUS.FOUND, '/portail?redirect=%2F')
    })

    it('renders the page for a visitor holding the dev pass', () => {
      const response = { redirect: vi.fn() }
      const next = vi.fn()

      accessPassGate.redirectWithoutPass(
        buildRequest({ path: '/', originalUrl: '/', cookie: 'locale=fr; ghosty_dev_access=pass' }),
        response,
        next,
      )

      expect(next).toHaveBeenCalledOnce()
      expect(response.redirect).not.toHaveBeenCalled()
    })

    it('always renders the admin portal, whatever its query', () => {
      const response = { redirect: vi.fn() }
      const next = vi.fn()

      accessPassGate.redirectWithoutPass(
        buildRequest({
          path: '/portail',
          originalUrl: '/portail?redirect=%2F',
          cookie: undefined,
        }),
        response,
        next,
      )

      expect(next).toHaveBeenCalledOnce()
      expect(response.redirect).not.toHaveBeenCalled()
    })
  })
})
