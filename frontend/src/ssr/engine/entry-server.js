import { createHead, transformHtmlTemplate } from '@unhead/vue/server'
import { renderToString } from 'vue/server-renderer'
import { serverApp } from '@/ssr/server-app.js'
import { storeRegistry } from '@/ssr/store-registry.js'
import { locale, log } from '@/services/shortcuts/services-shortcut.js'
import { STATUS } from '@/constants/ajax-constants.js'
import { DEFAULT_LOCALE } from '@/config/locale-config.js'
import { servicesBoot } from '@/ssr/services-boot.js'
import { requestLocale } from '@/ssr/engine/request-locale.js'
import { stateScript } from '@/ssr/engine/state-script.js'

export { requestLocale } from '@/ssr/engine/request-locale.js'

export const render = (
  url,
  { cookie, locale: visitorLocale = DEFAULT_LOCALE, template = '' } = {},
) => {
  servicesBoot.bootServicesOnce()
  locale.setSource(requestLocale.current)

  return requestLocale.run(visitorLocale, () =>
    renderVisit(url, {
      cookie,
      visitorLocale,
      template,
    }),
  )
}

const renderVisit = async (url, { cookie, visitorLocale, template }) => {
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

  const { html, statusCode } = await internals.renderApp(prepared)
  const state = storeRegistry.serializeStores(prepared.stores)
  const page = await transformHtmlTemplate(head, internals.fillTemplate(template, { html, state }))

  return {
    html,
    state,
    page,
    statusCode,
  }
}

const renderApp = async prepared => {
  try {
    return { html: await renderToString(prepared.app), statusCode: prepared.statusCode }
  } catch (error) {
    log.error('[SSR] renderToString a échoué, fallback client :', error)
    return { html: '', statusCode: STATUS.SUCCESS }
  }
}

const fillTemplate = (template, { html, state }) => {
  return template
    .replace('<!--app-html-->', () => html)
    .replace('<!--ssr-state-->', () => stateScript.build(state))
}

export const internals = {
  renderApp,
  fillTemplate,
}
