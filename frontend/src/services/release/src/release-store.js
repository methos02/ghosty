import { readonly, ref } from 'vue'

const outdated = ref(false)

const markOutdated = () => {
  outdated.value = true
}

const isOutdated = () => {
  return outdated.value
}

const reset = () => {
  outdated.value = false
}

export const releaseStore = {
  markOutdated,
  isOutdated,
  reset,
}

export const useReleaseStore = () => ({
  outdated: readonly(outdated),
  releaseStore,
})
