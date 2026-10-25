/**
 * Redirects an already-authenticated user away from guest-only pages
 * (/login, /register). See middleware/auth.js for the counterpart and the
 * plugin ordering this relies on.
 */
export default defineNuxtRouteMiddleware((to) => {
  const authStore = useAuthStore()

  if (authStore.isAuthenticated) {
    const locale = String(to.name ?? '').endsWith('___en') ? 'en' : 'bn'
    return navigateTo(useLocalePath()('/', locale))
  }
})
