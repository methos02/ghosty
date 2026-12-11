<script setup>
import Header from '@/views/layout/HeaderComponent.vue'
import { t } from '@/services/shortcuts/services-shortcut.js'
import { useHowItWorksHead } from '@/head/use-how-it-works-head.js'

useHowItWorksHead()

const SECTIONS = [
  { key: 'principle', icon: 'fa-solid fa-book-open' },
  { key: 'start', icon: 'fa-solid fa-pen-nib' },
  { key: 'continue', icon: 'fa-solid fa-code-branch' },
  { key: 'multiverse', icon: 'fa-solid fa-sitemap' },
  { key: 'support', icon: 'fa-regular fa-heart' },
  { key: 'covers', icon: 'fa-regular fa-image' },
]

const PARAGRAPHS = ['p1', 'p2', 'p3']
</script>

<template>
  <div class="how-it-works | f-column">
    <Header />

    <nav
      class="how-it-works__nav | d-flex f-wrap j-center g-5 py-10 px-15"
      :aria-label="t('how_it_works.nav_label')"
    >
      <a
        v-for="section in SECTIONS"
        :key="section.key"
        :href="`#how-it-works-${section.key}`"
        class="how-it-works__nav-link | color-neutral-100 radius-10 px-15 py-5"
      >
        {{ t(`how_it_works.sections.${section.key}.title`) }}
      </a>
    </nav>

    <section
      v-for="(section, index) in SECTIONS"
      :id="`how-it-works-${section.key}`"
      :key="section.key"
      class="how-it-works__section"
    >
      <div
        class="how-it-works__banner | d-flex a-end"
        :class="`how-it-works__banner--${section.key}`"
      >
        <h1
          v-if="index === 0"
          class="how-it-works__title | w-xl color-neutral-100 fw-400"
        >
          {{ t(`how_it_works.sections.${section.key}.title`) }}
        </h1>
        <h2
          v-else
          class="how-it-works__title | w-xl color-neutral-100 fw-400"
        >
          {{ t(`how_it_works.sections.${section.key}.title`) }}
        </h2>
      </div>

      <div
        class="how-it-works__content | w-xl d-flex a-center g-35"
        :class="{ 'how-it-works__content--reversed': index % 2 === 1 }"
      >
        <i
          class="how-it-works__icon | color-primary"
          :class="section.icon"
        ></i>
        <div class="f-column g-15">
          <p
            v-for="paragraph in PARAGRAPHS"
            :key="paragraph"
            class="how-it-works__text"
          >
            {{ t(`how_it_works.sections.${section.key}.${paragraph}`) }}
          </p>
          <p
            v-if="section.key === 'principle'"
            class="how-it-works__promise | color-primary"
          >
            {{ t('how_it_works.promise') }}
          </p>
        </div>
      </div>
    </section>

    <div class="how-it-works__actions | d-flex f-wrap j-center g-20 py-50 px-20">
      <RouterLink
        :to="{ name: 'home' }"
        class="how-it-works__read | btn btn-primary-alt fs-600 px-30 py-10"
      >
        {{ t('how_it_works.read_novels') }}
      </RouterLink>
      <RouterLink
        :to="{ name: 'novel-create' }"
        class="how-it-works__start | btn btn-primary fs-600 px-30 py-10"
      >
        {{ t('how_it_works.start_novel') }}
      </RouterLink>
    </div>
  </div>
</template>

<style lang="scss">
@use '@/assets/scss/variables';

$banners: principle, start, continue, multiverse, support, covers;
$nav-height: 56px;

.how-it-works {
  min-height: 100vh;

  .header {
    background-color: var(--secondary);
  }

  &__nav {
    position: sticky;
    top: 0;
    z-index: 10;
    min-height: $nav-height;
    align-items: center;
    background-color: var(--secondary);
  }

  &__nav-link {
    font-size: 1.05rem;
    transition: background-color 0.3s;

    &:hover {
      background-color: var(--primary);
    }
  }

  &__section {
    display: flex;
    flex-direction: column;
    min-height: calc(100svh - #{$nav-height});
    scroll-margin-top: $nav-height;
  }

  &__banner {
    flex: 0 0 clamp(220px, 40svh, 380px);
    padding: 40px 20px;
    background-color: var(--secondary);
    background-position: center;
    background-size: cover;
    background-attachment: fixed;

    @each $banner in $banners {
      &--#{$banner} {
        background-image: url('@/assets/images/how-it-works/#{$banner}.webp');
      }
    }

    @media (max-width: variables.$md) {
      flex-basis: 200px;
      background-attachment: scroll;
    }
  }

  &__title {
    margin: 0 auto;
    font-size: clamp(2.5rem, 6vw, 4rem);
  }

  &__content {
    flex: 1;
    width: 100%;
    margin: 0 auto;
    max-width: 1000px;
    padding: 50px 20px;

    &--reversed {
      flex-direction: row-reverse;
    }

    @media (max-width: variables.$md) {
      flex-direction: column;

      &--reversed {
        flex-direction: column;
      }
    }
  }

  &__icon {
    flex: 0 0 auto;
    font-size: clamp(3rem, 8vw, 5rem);
    width: 120px;
    text-align: center;
  }

  &__text,
  &__promise {
    font-size: clamp(1.1rem, 2vw, 1.35rem);
    line-height: 1.6;
  }

  &__promise {
    font-style: italic;
  }
}
</style>
