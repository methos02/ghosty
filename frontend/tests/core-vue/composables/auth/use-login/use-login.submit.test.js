import { describe, it, expect, vi, afterEach } from 'vitest'
import { useLogin } from '@/core-vue/composables/auth/use-login.js'
import { auth, form } from '@/services/shortcuts/services-shortcut.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { userSeeder } from '&/utils/seeders/user-seeder.js'

describe('use-login', () => {
  describe('submit', () => {
    afterEach(() => {
      form.clearErrors()
      vi.clearAllMocks()
    })

    it('signs in with the typed credentials', async () => {
      const login = vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.SUCCESS })
      const { formDatas, login: loginForm } = useLogin()
      formDatas.value = userSeeder.getLoginForm()

      const isAuthenticated = await loginForm.submit()

      expect(isAuthenticated).toBe(true)
      expect(login).toHaveBeenCalledWith(userSeeder.getLoginForm())
      expect(form.hasError()).toBe(false)
    })

    it('does not call the api when the form is empty', async () => {
      const login = vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.SUCCESS })
      const { login: loginForm } = useLogin()

      const isAuthenticated = await loginForm.submit()

      expect(isAuthenticated).toBe(false)
      expect(login).not.toHaveBeenCalled()
    })

    it('shows the rejection under the form when the api refuses the credentials', async () => {
      vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.ERROR })
      const { formDatas, login: loginForm } = useLogin()
      formDatas.value = userSeeder.getLoginForm()

      const isAuthenticated = await loginForm.submit()

      expect(isAuthenticated).toBe(false)
      expect(form.getError('login.unauthorize')).toBe('auth.login_error_token')
    })
  })
})
