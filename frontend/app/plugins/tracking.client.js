/**
 * One page view per rendered route, initial load included. `page:finish`
 * fires after Nuxt has flushed the new page's <head> to the DOM (see
 * nuxt/dist/head/runtime/install-client-head.js), so document.title is
 * already the new page's title here. A repeat of the same fullPath (e.g.
 * a nested Suspense resolving twice) is not a new view.
 */
export default defineNuxtPlugin((nuxtApp) => {
  const router = useRouter()
  const { trackPageView } = useTracking()
  let lastTrackedPath = null

  nuxtApp.hook('page:finish', () => {
    const path = router.currentRoute.value.fullPath
    if (path === lastTrackedPath) return
    lastTrackedPath = path

    setTimeout(trackPageView, 0)
  })
})
