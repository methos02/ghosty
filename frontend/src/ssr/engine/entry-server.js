import { createHead } from '@unhead/vue/server'
import { renderToString } from 'vue/server-renderer'
import { serverApp } from '@/ssr/server-app.js'
import { storeRegistry } from '@/ssr/store-registry.js'
import { locale, log } from '@/services/shortcuts/services-shortcut.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { DEFAULT_LOCALE } from '@/constants/locale-constants.js'
import { servicesBoot } from '@/ssr/services-boot.js'
import { requestLocale } from '@/ssr/engine/request-locale.js'

export const render = (url, { cookie, locale: visitorLocale = DEFAULT_LOCALE } = {}) => {
  servicesBoot.bootServicesOnce()
  locale.setSource(requestLocale.current)

  return requestLocale.run(visitorLocale, () => renderInLocale(url, { cookie, visitorLocale }))
}

const renderInLocale = async (url, { cookie, visitorLocale }) => {
  const prepared = await serverApp.prepare(url, { cookie, locale: visitorLocale })
  if (prepared.redirect) {
    return {
      redirect: prepared.redirect,
      statusCode: prepared.statusCode,
    }
  }

  const head = createHead()
  head.push({ htmlAttrs: { lang: visitorLocale } })
  prepared.app.use(head)

  try {
    const html = await renderToString(prepared.app)
    return {
      html,
      head,
      state: storeRegistry.serializeStores(prepared.stores),
      statusCode: prepared.statusCode,
    }
  } catch (error) {
    log.error('[SSR] renderToString a échoué, fallback client :', error)
    return {
      html: '',
      head,
      state: storeRegistry.serializeStores(prepared.stores),
      statusCode: STATUS.SUCCESS,
    }
  }
}
