/**
 * Redirects a guest to /login, preserving the page they were headed to via
 * ?redirect=. Relies on plugins/auth.js having already resolved
 * useAuthStore().user before any middleware runs (Nuxt's plugin-then-
 * middleware ordering) — this middleware only reads state, never fetches.
 */
export default defineNuxtRouteMiddleware((to) => {
  const authStore = useAuthStore()

  if (!authStore.isAuthenticated) {
    return navigateTo({ path: '/login', query: { redirect: to.fullPath } })
  }
})
