<script setup>
import { t } from '@/services/shortcuts/services-shortcut.js'
import { useReleaseStore } from '@/services/release/src/release-store.js'
import { releaseFunctions } from '@/services/release/src/release-functions.js'

const { outdated } = useReleaseStore()
</script>

<template>
  <div
    v-if="outdated"
    class="release-notice | d-flex a-center g-10 bg-neutral-900"
    role="status"
  >
    <p>{{ t('release.available') }}</p>
    <button
      type="button"
      class="btn btn-primary"
      @click="releaseFunctions.reload"
    >
      {{ t('release.reload') }}
    </button>
  </div>
</template>

<style lang="scss" scoped>
.release-notice {
  position: fixed;
  inset: auto 16px 16px auto;
  max-width: calc(100vw - 32px);
  padding: 12px 16px;
  border-radius: 5px;
  box-shadow: 0 0 3px #444;
  z-index: 100;
}
</style>
