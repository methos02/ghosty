import { t } from '@/services/shortcuts/services-shortcut.js'
import { headService } from '@/head/head-service.js'

export const useHowItWorksHead = () => {
  headService.set({
    title: t('how_it_works.title'),
    meta: [{ name: 'description', content: t('how_it_works.description') }],
  })
}
