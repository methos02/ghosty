import { describe, it, expect, afterEach } from 'vitest'
import { requestInterceptor } from '@/services/ajax/src/models/request-interceptor.js'
import { localeFunctions } from '@/services/locale/src/locale-functions.js'
import { Request } from '@/services/ajax/src/models/request.js'

describe('request-interceptor', () => {
  describe('requestInterceptor', () => {
    let requestId

    afterEach(() => {
      localeFunctions.setLocaleSource(undefined)
      Request.remove(requestId)
    })

    it('asks the api to answer in the language of the visitor', () => {
      localeFunctions.setLocaleSource(() => 'nl')

      requestId = Request.init({ api: 'ghosty' }, {})

      const config = requestInterceptor({ requestId })

      expect(config.headers['Accept-Language']).toBe('nl')
    })
  })
})
