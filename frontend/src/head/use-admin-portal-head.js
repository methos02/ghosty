import { t } from '@/services/shortcuts/services-shortcut.js'
import { headService } from '@/head/head-service.js'

export const useAdminPortalHead = () => {
  headService.set({
    title: t('auth.login_title'),
    meta: [{ name: 'robots', content: 'noindex' }],
  })
}
