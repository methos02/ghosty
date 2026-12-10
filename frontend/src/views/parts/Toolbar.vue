<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import DropdownComponent from '@/components/DropdownComponent.vue'
import { useNovelFilterStore } from '@/core-vue/stores/novels/novel-filter-store.js'
import { useNovelSearch } from '@/core-vue/composables/novels/use-novel-search.js'
import { GenreController } from '@/apis/genres/controllers/genre-controller.js'
import { locale, t } from '@/services/shortcuts/services-shortcut.js'
import { ajaxHelper } from '@/core/helpers/ajax-helper.js'
import { useLocaleStore } from '@/services/locale/src/locale-store.js'

const mode = defineModel('mode', {
  type: String,
  default: 'read',
})

const { genreId, language } = useNovelFilterStore()
const { novelSearch } = useNovelSearch()

const genreDropdown = ref()
const languageDropdown = ref()
const genres = ref([])
const offeredLocales = locale.offered()
const isMultilingual = locale.isMultilingual()
const interfaceLocale = useLocaleStore().current

const shownLanguage = computed(() => language.value ?? interfaceLocale.value)

const currentGenre = computed(() => genres.value.find(genre => genre.id === genreId.value))

const pickGenre = async id => {
  genreDropdown.value?.hide()
  await novelSearch.filterByGenre(id)
}

const pickLanguage = async code => {
  languageDropdown.value?.hide()
  await novelSearch.filterByLanguage(code)
}

watch(interfaceLocale, () => novelSearch.followInterfaceLanguage())

onMounted(async () => {
  const response = await GenreController.list()
  if (!ajaxHelper.isSuccess(response.status)) {
    return
  }

  genres.value = response.genres
})
</script>

<template>
  <div
    class="toolbar | d-flex a-end j-center p-relative w-100"
    :class="{ 'toolbar--multilingual': isMultilingual }"
  >
    <div
      v-if="mode === 'read'"
      class="toolbar__side | left d-flex a-center g-10"
    >
      <span class="toolbar__label | color-neutral-100">
        {{ t('toolbar.sort') }}
      </span>
      <button
        type="button"
        disabled
        class="toolbar__dropdown toolbar__dropdown--disabled | bg-neutral-100 radius-10 d-flex a-center j-between px-5"
        :title="t('toolbar.sort_unavailable')"
      >
        <span class="toolbar__dropdown-text | fs-300 flex-1">
          {{ t('toolbar.sort_top') }}
        </span>
        <i class="toolbar__icon | fas fa-chevron-down d-flex a-center j-center"></i>
      </button>
    </div>

    <div class="toolbar__center | f-column">
      <div class="toolbar__modes | d-flex">
        <button
          class="toolbar__mode | flex-1 text-center pointer color-neutral-100 fs-600 fw-400 py-10"
          :class="{ 'toolbar__mode--active': mode === 'create' }"
          @click="mode = 'create'"
        >
          {{ t('toolbar.new_novel') }}
        </button>
        <button
          class="toolbar__mode | flex-1 text-center pointer color-neutral-100 fs-600 fw-400 py-10"
          :class="{ 'toolbar__mode--active': mode === 'read' }"
          @click="mode = 'read'"
        >
          {{ t('toolbar.read_continue') }}
        </button>
      </div>
    </div>

    <div
      v-if="mode === 'read'"
      class="toolbar__side | right d-flex a-center g-10"
    >
      <span class="toolbar__label | color-neutral-100">
        {{ t('toolbar.genre') }}
      </span>
      <DropdownComponent
        ref="genreDropdown"
        orientation="right"
      >
        <template #button>
          <button
            class="toolbar__dropdown | bg-neutral-100 bg-neutral-300-hover radius-10 d-flex a-center j-between px-5 pointer"
          >
            <span class="toolbar__dropdown-text | fs-300 flex-1">
              {{ currentGenre?.label ?? t('toolbar.all_genres') }}
            </span>
            <i class="toolbar__icon | fas fa-chevron-down d-flex a-center j-center"></i>
          </button>
        </template>
        <template #items>
          <div class="dropdown-menu">
            <button
              class="dropdown-item | py-5 px-10 pointer"
              :class="{ 'dropdown-item--active': genreId === undefined }"
              @click="pickGenre(undefined)"
            >
              {{ t('toolbar.all_genres') }}
            </button>
            <button
              v-for="genre in genres"
              :key="genre.id"
              class="dropdown-item | py-5 px-10 pointer"
              :class="{ 'dropdown-item--active': genreId === genre.id }"
              @click="pickGenre(genre.id)"
            >
              {{ genre.label }}
            </button>
          </div>
        </template>
      </DropdownComponent>
      <DropdownComponent
        v-if="isMultilingual"
        ref="languageDropdown"
        orientation="right"
        class="toolbar__language"
      >
        <template #button>
          <button
            class="toolbar__dropdown toolbar__dropdown--language | bg-neutral-100 bg-neutral-300-hover radius-10 d-flex a-center j-between px-5 pointer"
            :aria-label="t('toolbar.language')"
          >
            <span class="toolbar__dropdown-text | fs-300 flex-1">
              {{ offeredLocales[shownLanguage].short }}
            </span>
            <i class="toolbar__icon | fas fa-chevron-down d-flex a-center j-center"></i>
          </button>
        </template>
        <template #items>
          <div class="dropdown-menu">
            <button
              v-for="(offeredLocale, code) in offeredLocales"
              :key="code"
              class="dropdown-item dropdown-item--language | py-5 px-10 pointer"
              :class="{ 'dropdown-item--active': shownLanguage === code }"
              @click="pickLanguage(code)"
            >
              {{ offeredLocale.name }}
            </button>
          </div>
        </template>
      </DropdownComponent>
    </div>
  </div>
</template>

<style lang="scss" scoped>
@use '@/assets/scss/variables';

.toolbar {
  &__side {
    height: 40px;
    width: 232px;
    padding-inline: 16px;
    background-color: rgba(0, 0, 0, 0.8);

    &.left {
      border-radius: 10px 0 0 0;
      justify-content: flex-end;
    }
    &.right {
      border-radius: 0 10px 0 0;
      justify-content: flex-start;
    }
  }

  &__label {
    font-size: 16px;
    line-height: 24px;
    opacity: 0.9;
    white-space: nowrap;
  }

  &__dropdown {
    height: 24px;
    width: 125px;
    border: none;
    transition: background-color 0.3s;

    &--disabled {
      opacity: 0.55;
      cursor: not-allowed;
    }
  }

  &__dropdown-text {
    text-align: left;
  }

  &__icon {
    font-size: 12px;
    width: 16px;
    height: 16px;
  }

  &__center {
    width: 420px;
  }

  &--multilingual &__side {
    width: 312px;
  }

  &__dropdown--language {
    width: 70px;
  }

  &__modes {
    height: 56px;
    border-radius: 10px 10px 0 0;
    overflow: hidden;
  }

  @media (max-width: variables.$md) {
    flex-wrap: wrap;

    &__center {
      order: -1;
      width: 100%;
    }

    &__modes {
      border-radius: 0;
    }

    &__side {
      width: 50%;
      padding-inline: 10px;

      &.left,
      &.right {
        border-radius: 0;
        justify-content: space-between;
      }
    }

    &__side > .dropdown,
    &__dropdown {
      flex: 1;
      min-width: 0;
    }

    &__side > .dropdown &__dropdown {
      width: 100%;
    }

    &__dropdown-text {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    &__label {
      font-size: var(--fs-400);
    }
  }

  &__mode {
    border: none;
    background-color: var(--primary-700);
    color: rgba(255, 255, 255, 0.7);
    transition:
      background-color 0.3s,
      color 0.3s;

    &:hover {
      color: var(--neutral-100);
    }

    &--active,
    &--active:hover {
      background-color: var(--primary);
      color: var(--neutral-100);
    }
  }
}

.dropdown-menu {
  display: flex;
  flex-direction: column;
}

.dropdown-item {
  background: white;
  border: none;
  text-align: left;
  transition: background-color 0.2s;
  white-space: nowrap;

  &:hover {
    background-color: var(--neutral-200);
  }

  &--active {
    background-color: var(--primary-100);
    color: var(--primary-700);
    font-weight: 500;
  }
}
</style>
