/**
 * Resolves the current session into app state once per request (SSR) /
 * once per app boot (client) — exactly what docs/PROJECT_ARCHITECTURE.md
 * §5.4 step 5 already documents as the intended flow ("GET /api/v1/auth/me
 * is called both during SSR... and client-side to resolve the current
 * session into app state"), just not wired up until this phase.
 *
 * Runs before route middleware (Nuxt's plugin-then-middleware ordering),
 * so `auth`/`guest` middleware can read `useAuthStore().user` directly
 * without each having to call fetchUser() itself. On the client, plugins
 * only run once at boot — later SPA navigations reuse the already-cached
 * Pinia state, no repeated request.
 */
export default defineNuxtPlugin(async () => {
  const authStore = useAuthStore()

  if (!authStore.loaded) {
    await authStore.fetchUser()
  }
})
