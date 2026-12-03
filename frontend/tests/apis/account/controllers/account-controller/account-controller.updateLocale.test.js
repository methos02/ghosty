import { describe, it, expect, vi, afterEach } from 'vitest'
import { AccountController } from '@/apis/account/controllers/account-controller.js'
import { AccountRepository } from '@/apis/account/repositories/account-repository.js'
import { STATUS } from '@/constants/ajax-constants.js'

describe('account-controller', () => {
  afterEach(() => {
    vi.clearAllMocks()
  })

  describe('updateLocale', () => {
    it('sends the chosen language to the account', async () => {
      const updateLocale = vi.spyOn(AccountRepository, 'updateLocale').mockResolvedValue({
        status: STATUS.NO_CONTENT,
        data: '',
      })

      const response = await AccountController.updateLocale('nl')

      expect(updateLocale).toHaveBeenCalledWith({ body: { locale: 'nl' } })
      expect(response.status).toBe(STATUS.SUCCESS)
    })
  })
})
