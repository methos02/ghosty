import { STATUS } from '../../constants/ajax-constants.js'

const PASS_COOKIE = 'ghosty_dev_access'
const PORTAL_PATH = '/portail'

const isEnabled = environment => environment.GHOSTY_ADMINS_ONLY === 'true'

const redirectWithoutPass = (req, response, next) => {
  const hasPass = req.headers.cookie?.includes(`${PASS_COOKIE}=`) === true

  if (hasPass || req.path === PORTAL_PATH) {
    next()
    return
  }

  response.redirect(STATUS.FOUND, `${PORTAL_PATH}?redirect=${encodeURIComponent(req.originalUrl)}`)
}

export const accessPassGate = {
  isEnabled,
  redirectWithoutPass,
}
