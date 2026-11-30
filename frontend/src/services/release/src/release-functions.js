import { app } from '@/config/app-config.js'
import { utilsH } from '@/core/helpers/utils-helper.js'
import { releaseStore } from '@/services/release/src/release-store.js'

const VERSION_HEADER = 'X-App-Version'
const RETURN_CHECK_INTERVAL_MS = 300_000

const state = {
  lastReturnCheckAt: 0,
}

const watchHeaders = headers => {
  if (utilsH.isSsr()) {
    return
  }

  if (!internals.isOutdated(headers)) {
    return
  }

  releaseStore.markOutdated()
}

const listen = () => {
  document.addEventListener('visibilitychange', internals.checkOnReturn)
  globalThis.addEventListener('vite:preloadError', internals.reloadOnMissingChunk)
}

const reload = () => {
  globalThis.location.reload()
}

export const releaseFunctions = {
  watchHeaders,
  listen,
  reload,
}

const isOutdated = headers => {
  const serverVersion = headers.get(VERSION_HEADER)

  return serverVersion !== null && serverVersion !== app.version
}

const checkOnReturn = async () => {
  if (document.visibilityState !== 'visible') {
    return
  }

  if (Date.now() - state.lastReturnCheckAt < RETURN_CHECK_INTERVAL_MS) {
    return
  }

  state.lastReturnCheckAt = Date.now()

  releaseFunctions.watchHeaders(await internals.fetchPageHeaders())
}

const fetchPageHeaders = async () => {
  try {
    const response = await fetch(globalThis.location.href, {
      method: 'HEAD',
      cache: 'no-store',
      credentials: 'same-origin',
    })

    return response.headers
  } catch {
    return new Headers()
  }
}

const reloadOnMissingChunk = event => {
  event.preventDefault()
  releaseFunctions.reload()
}

export const internals = {
  isOutdated,
  checkOnReturn,
  fetchPageHeaders,
  reloadOnMissingChunk,
  state,
}
