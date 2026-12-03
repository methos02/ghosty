import { servicesM } from '@/services/services-manager.js'
export const locale = {
  current: () => servicesM.service('locale:getCurrentLocale'),
  switchTo: newLocale => servicesM.service('locale:switchLocale', [newLocale]),
  setSource: localeSource => servicesM.service('locale:setLocaleSource', [localeSource]),
  t: (textKey, params = {}) => servicesM.service('locale:t', [textKey, params]),
}

export const t = (textKey, params = {}) => locale.t(textKey, params)
