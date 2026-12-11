import { describe, it, expect, vi, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import HowItWorksPage from '@/views/HowItWorksPage.vue'
import { t } from '@/services/shortcuts/services-shortcut.js'
import { routerPlugin } from '@/services/router/src/router-plugin.js'

const router = routerPlugin.getRouter()

describe('HowItWorksPage.vue', () => {
  let wrapper

  afterEach(() => {
    wrapper?.unmount()
    wrapper = undefined
    vi.clearAllMocks()
  })

  it('explains the multiverse step by step, from the principle to the covers', () => {
    wrapper = mount(HowItWorksPage, { global: { plugins: [router] } })

    expect(wrapper.find('h1').text()).toBe(t('how_it_works.sections.principle.title'))
    expect(wrapper.find('.how-it-works__promise').text()).toBe(t('how_it_works.promise'))
    expect(wrapper.findAll('.how-it-works__section h2').map(title => title.text())).toEqual([
      t('how_it_works.sections.start.title'),
      t('how_it_works.sections.continue.title'),
      t('how_it_works.sections.multiverse.title'),
      t('how_it_works.sections.support.title'),
      t('how_it_works.sections.covers.title'),
    ])
  })

  it('links each section from the page navigation', () => {
    wrapper = mount(HowItWorksPage, { global: { plugins: [router] } })

    const anchors = wrapper.findAll('.how-it-works__nav-link').map(link => link.attributes('href'))
    const sectionIds = wrapper
      .findAll('.how-it-works__section')
      .map(section => `#${section.attributes('id')}`)
    expect(anchors).toEqual(sectionIds)
  })

  it('leads to the novels to read and to the writing of a first chapter', () => {
    wrapper = mount(HowItWorksPage, { global: { plugins: [router] } })

    const readLink = wrapper.findComponent('.how-it-works__read')
    const startLink = wrapper.findComponent('.how-it-works__start')
    expect(readLink.props('to')).toEqual({ name: 'home' })
    expect(startLink.props('to')).toEqual({ name: 'novel-create' })
  })
})
