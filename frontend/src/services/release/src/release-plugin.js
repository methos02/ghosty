import ReleaseNotice from '@/services/release/views/ReleaseNoticeComponent.vue'
import { h, render } from 'vue'
import { utilsH } from '@/core/helpers/utils-helper.js'
import { releaseFunctions } from '@/services/release/src/release-functions.js'

export const releasePlugin = () => ({
  install() {
    if (utilsH.isSsr()) {
      return
    }

    const container = document.createElement('div')
    document.body.append(container)

    const notice = h(ReleaseNotice)
    render(notice, container)
    releaseFunctions.listen()
  },
})
