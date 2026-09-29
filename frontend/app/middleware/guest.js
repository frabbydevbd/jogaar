/**
 * Redirects an already-authenticated user away from guest-only pages
 * (/login, /register). See middleware/auth.js for the counterpart and the
 * plugin ordering this relies on.
 */
export default defineNuxtRouteMiddleware(() => {
  const authStore = useAuthStore()

  if (authStore.isAuthenticated) {
    return navigateTo('/')
  }
})
