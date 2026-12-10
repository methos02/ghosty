import { describe, it, expect, vi, afterEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import LocaleComponent from '@/services/locale/views/LocaleComponent.vue'
import { AccountController } from '@/apis/account/controllers/account-controller.js'
import { locale } from '@/services/shortcuts/services-shortcut.js'
import { useAuthStore } from '@/services/auth/src/auth-store.js'
import { controllerSuccess } from '&/utils/helpers/controller-response.js'
import { userSeeder } from '&/utils/seeders/user-seeder.js'

describe('LocaleComponent.vue', () => {
  let wrapper

  afterEach(async () => {
    wrapper?.unmount()
    wrapper = undefined
    useAuthStore().clear()
    await locale.switchTo('fr')
    vi.clearAllMocks()
  })

  it('saves the chosen language as the preference of the signed-in reader', async () => {
    useAuthStore().setUser(userSeeder.getUser())
    const updateLocale = vi
      .spyOn(AccountController, 'updateLocale')
      .mockResolvedValue(controllerSuccess())
    wrapper = mount(LocaleComponent)

    await wrapper.find('#local-change-nl').trigger('click')
    await vi.waitFor(() => expect(updateLocale).toHaveBeenCalled())

    expect(locale.current()).toBe('nl')
    expect(wrapper.find('#locale-dropdown-button').text()).toBe('NL')
    expect(updateLocale).toHaveBeenCalledWith('nl')
  })

  it('only translates the interface of a guest', async () => {
    const updateLocale = vi.spyOn(AccountController, 'updateLocale')
    wrapper = mount(LocaleComponent)

    await wrapper.find('#local-change-nl').trigger('click')
    await vi.waitFor(() => expect(locale.current()).toBe('nl'))
    await flushPromises()

    expect(updateLocale).not.toHaveBeenCalled()
  })
})
