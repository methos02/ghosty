import { viewerOptions } from '@/ssr/async-data/viewer-options.js'

export const novelDetailAsyncData = async ({ stores, route, cookie }) => {
  const { useNovelDetail } = await import('@/core-vue/composables/novels/use-novel-detail.js')
  const { novelDetail } = useNovelDetail({ novelStore: stores.novel })

  const response = await novelDetail.selectBySlug(route.params.slug, viewerOptions(cookie))

  return { statusCode: response.status }
}
