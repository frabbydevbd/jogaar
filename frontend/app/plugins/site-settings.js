/**
 * Loads the admin-managed SEO defaults + tracking IDs before anything
 * renders, so app.vue's useSiteHead() can put them in the SSR <head> — the
 * same once-per-request plugin pattern as plugins/auth.js. On the client
 * the store arrives hydrated from the SSR payload, so this is a no-op.
 */
export default defineNuxtPlugin(async () => {
  await useSiteSettingsStore().fetchSettings()
})
