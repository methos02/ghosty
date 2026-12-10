<script setup>
import Dropdown from '@/components/DropdownComponent.vue'
import { ref } from 'vue'
import { locale, t } from '@/services/shortcuts/services-shortcut.js'
import { useAuthStore } from '@/services/auth/src/auth-store.js'
import { AccountController } from '@/apis/account/controllers/account-controller.js'

const locales = locale.offered()
const dropdown = ref()
const authStore = useAuthStore()

const changeLocale = async newLocale => {
  dropdown.value.hide()
  await locale.switchTo(newLocale)

  if (!authStore.isAuthenticated.value) {
    return
  }

  await AccountController.updateLocale(newLocale)
}
</script>

<template>
  <Dropdown
    ref="dropdown"
    orientation="right"
    class="locale-dropdown"
  >
    <template v-slot:button>
      <button
        id="locale-dropdown-button"
        type="button"
        class="p-10 radius-5 bg-primary-300-hover pointer color-neutral-100 fw-2rem"
      >
        {{ locale.current().toUpperCase() }}
        <i class="fa-solid fa-chevron-down ml-10"></i>
      </button>
    </template>
    <template v-slot:items>
      <ul class="f-column g-5">
        <li
          v-for="(language, initial) in locales"
          :key="initial"
        >
          <button
            :id="`local-change-${initial}`"
            type="button"
            :aria-label="t('locale.lang_change', { lang: language.name })"
            @click="changeLocale(initial)"
            class="pointer d-flex a-center g-10 w-100 link-bg py-5 px-10"
          >
            <span>{{ language.name }}</span>
          </button>
        </li>
      </ul>
    </template>
  </Dropdown>
</template>

<style lang="scss">
.locale-dropdown [data-items] {
  width: max-content;
  padding-block: 3px;
}
</style>
