import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import express from 'express'
import { transformHtmlTemplate } from '@unhead/vue/server'
import { log } from './src/services/shortcuts/log-shortcut.js'
import { STATUS } from './src/constants/ajax-constants.js'
import { stateScript } from './src/ssr/engine/state-script.js'
import { releaseHelper } from './src/core/helpers/release-helper.js'
import { accessPassGate } from './src/ssr/engine/access-pass-gate.js'
import { requestLocale } from './src/ssr/engine/request-locale.js'

const __dirname = path.dirname(fileURLToPath(import.meta.url))

const isProduction = process.env.NODE_ENV === 'production' || process.argv.includes('--prod')
const DEFAULT_PORT = 5173

const port = Number(process.env.PORT) || DEFAULT_PORT

// eslint-disable-next-line unicorn/no-global-object-property-assignment
globalThis.__SSR_ORIGIN__ = process.env.SSR_ORIGIN || `http://localhost:${port}`

// @see ../backend/memory-bank/decisions/ADR-04-token-en-cookie-httponly.md
const browserUrl = process.env.SSR_PUBLIC_URL || `http://localhost:${port}`

const SECURITY_HEADERS = {
  'X-Content-Type-Options': 'nosniff',
  'X-Frame-Options': 'DENY',
  'Referrer-Policy': 'strict-origin-when-cross-origin',
  'Content-Security-Policy': "frame-ancestors 'none'; base-uri 'self'; object-src 'none'",
}

const RELEASE_HEADERS = {
  'X-App-Version': releaseHelper.version(__dirname),
}

const PRODUCTION_SECURITY_HEADERS = {
  'Strict-Transport-Security': 'max-age=31536000',
}

const applySecurityHeaders = (req, response, next) => {
  response.set(SECURITY_HEADERS)
  response.set(RELEASE_HEADERS)

  if (isProduction) {
    response.set(PRODUCTION_SECURITY_HEADERS)
  }

  next()
}

// eslint-disable-next-line max-params
const sendServerError = (error, req, response, next) => {
  log.error('SSR render failed', error)

  if (response.headersSent) {
    next(error)
    return
  }

  response.status(STATUS.ERROR_SERVER).type('text/plain').send('Internal Server Error')
}

const buildHtml = (template, rendered) => {
  return template
    .replace('<!--app-html-->', () => rendered.html ?? '')
    .replace('<!--ssr-state-->', () => stateScript.build(rendered.state))
}

const sendRendered = async (response, rendered) => {
  if (rendered.redirect) {
    response.redirect(rendered.statusCode ?? STATUS.FOUND, rendered.redirect)
    return
  }

  const html = await transformHtmlTemplate(rendered.head, rendered.template)
  response
    .status(rendered.statusCode ?? STATUS.SUCCESS)
    .set({ 'Content-Type': 'text/html', 'Cache-Control': 'private, no-store' })
    .send(html)
}

const registerAccessPassGate = app => {
  if (!accessPassGate.isEnabled(process.env)) {
    return
  }

  app.use(accessPassGate.redirectWithoutPass)
}

const createDevelopmentServer = async app => {
  const { createServer } = await import('vite')
  const vite = await createServer({
    root: __dirname,
    appType: 'custom',
    server: { middlewareMode: true },
  })

  app.use(vite.middlewares)
  registerAccessPassGate(app)

  app.use('*all', async (req, response, next) => {
    try {
      const url = req.originalUrl
      const rawTemplate = fs.readFileSync(path.resolve(__dirname, 'index.html'), 'utf8')
      const template = await vite.transformIndexHtml(url, rawTemplate)
      const { render } = await vite.ssrLoadModule('/src/ssr/engine/entry-server.js')

      const locale = requestLocale.negotiate(req, response)
      const rendered = await render(url, { cookie: req.headers.cookie, locale })
      await sendRendered(response, { ...rendered, template: buildHtml(template, rendered) })
    } catch (error) {
      vite.ssrFixStacktrace(error)
      next(error)
    }
  })
}

const createProductionServer = async app => {
  const clientDir = path.resolve(__dirname, 'dist/client')
  const template = fs.readFileSync(path.resolve(clientDir, 'index.html'), 'utf8')
  const { render } = await import('./dist/server/entry-server.js')

  app.use(express.static(clientDir, { index: false }))
  registerAccessPassGate(app)

  app.use('*all', async (req, response, next) => {
    try {
      const locale = requestLocale.negotiate(req, response)
      const rendered = await render(req.originalUrl, { cookie: req.headers.cookie, locale })
      await sendRendered(response, { ...rendered, template: buildHtml(template, rendered) })
    } catch (error) {
      next(error)
    }
  })

  app.use(sendServerError)
}

const start = async () => {
  if (isProduction) {
    process.env.NODE_ENV = 'production'
  }

  const app = express()
  app.disable('x-powered-by')
  app.use(applySecurityHeaders)

  if (isProduction) {
    await createProductionServer(app)
  }

  if (!isProduction) {
    await createDevelopmentServer(app)
  }

  app.listen(port, () => {
    log.info(`SSR server (${isProduction ? 'prod' : 'dev'}) → ${browserUrl}`)
  })
}

await start()
