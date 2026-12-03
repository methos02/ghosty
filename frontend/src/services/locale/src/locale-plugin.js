import { localeFunctions } from '@/services/locale/src/locale-functions.js'

const state = {
  translater: undefined,
}

export const localePlugin = async () => {
  state.translater ??= localeFunctions.init()
  await localeFunctions.ensureLocaleMessages(localeFunctions.currentLocale())

  return {
    install(app) {
      app.use(state.translater)
    },
  }
}
