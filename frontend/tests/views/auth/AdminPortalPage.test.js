import { describe, it, expect, vi, afterEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import AdminPortalPage from '@/views/auth/AdminPortalPage.vue'
import { auth, form, route, router, t } from '@/services/shortcuts/services-shortcut.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { userSeeder } from '&/utils/seeders/user-seeder.js'

describe('AdminPortalPage.vue', () => {
  let wrapper

  afterEach(() => {
    wrapper?.unmount()
    wrapper = undefined
    form.clearErrors()
    vi.clearAllMocks()
  })

  it('announces the dev restriction and offers only the sign-in', () => {
    wrapper = mount(AdminPortalPage)

    expect(wrapper.text()).toContain(t('auth.admin_portal_notice'))
    expect(wrapper.text()).toContain(t('auth.login_button'))
    expect(wrapper.text()).not.toContain(t('auth.register_switch'))
  })

  it('goes back to the requested page once signed in', async () => {
    vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.SUCCESS })
    vi.spyOn(route, 'get').mockReturnValue('/novels/the-ghost')
    const push = vi.spyOn(router, 'push').mockResolvedValue(true)
    wrapper = mount(AdminPortalPage)

    const credentials = userSeeder.getLoginForm()
    await wrapper.find('input[name="login.identifier"]').setValue(credentials.identifier)
    await wrapper.find('input[name="login.password"]').setValue(credentials.password)
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(push).toHaveBeenCalledWith('/novels/the-ghost')
  })

  it('goes home once signed in when no page was requested', async () => {
    vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.SUCCESS })
    vi.spyOn(route, 'get').mockReturnValue(undefined)
    const push = vi.spyOn(router, 'push').mockResolvedValue(true)
    wrapper = mount(AdminPortalPage)

    const credentials = userSeeder.getLoginForm()
    await wrapper.find('input[name="login.identifier"]').setValue(credentials.identifier)
    await wrapper.find('input[name="login.password"]').setValue(credentials.password)
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(push).toHaveBeenCalledWith('/')
  })

  it('refuses to leave the site after sign-in when the requested page is external', async () => {
    vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.SUCCESS })
    vi.spyOn(route, 'get').mockReturnValue('//evil.example/phishing')
    const push = vi.spyOn(router, 'push').mockResolvedValue(true)
    wrapper = mount(AdminPortalPage)

    const credentials = userSeeder.getLoginForm()
    await wrapper.find('input[name="login.identifier"]').setValue(credentials.identifier)
    await wrapper.find('input[name="login.password"]').setValue(credentials.password)
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(push).toHaveBeenCalledWith('/')
  })

  it('stays on the page when the credentials are rejected', async () => {
    vi.spyOn(auth, 'login').mockResolvedValue({ status: STATUS.ERROR })
    const push = vi.spyOn(router, 'push').mockResolvedValue(true)
    wrapper = mount(AdminPortalPage)

    const credentials = userSeeder.getLoginForm()
    await wrapper.find('input[name="login.identifier"]').setValue(credentials.identifier)
    await wrapper.find('input[name="login.password"]').setValue(credentials.password)
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(push).not.toHaveBeenCalled()
    expect(form.getError('login.unauthorize')).toBe('auth.login_error_token')
  })
})
