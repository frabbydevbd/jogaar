/**
 * Redirects a guest to /login, preserving the page they were headed to via
 * ?redirect=. Relies on plugins/auth.js having already resolved
 * useAuthStore().user before any middleware runs (Nuxt's plugin-then-
 * middleware ordering) — this middleware only reads state, never fetches.
 */
export default defineNuxtRouteMiddleware((to) => {
  const authStore = useAuthStore()

  if (!authStore.isAuthenticated) {
    // Stay in the language of the page being visited (/en/... → /en/login).
    const locale = String(to.name ?? '').endsWith('___en') ? 'en' : 'bn'
    return navigateTo(useLocalePath()({ path: '/login', query: { redirect: to.fullPath } }, locale))
  }
})
