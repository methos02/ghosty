import { describe, it, expect, afterEach } from 'vitest'
import { cookieHelper } from '@/core/helpers/cookie-helper.js'

describe('cookie-helper', () => {
  describe('set', () => {
    afterEach(() => {
      document.cookie = 'ghosty_test=; max-age=0'
    })

    it('stores a cookie the browser sends back to the site', () => {
      cookieHelper.set('ghosty_test', 'nl', 60)

      expect(cookieHelper.read()).toContain('ghosty_test=nl')
    })
  })
})
