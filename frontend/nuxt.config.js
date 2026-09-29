import tailwindcss from '@tailwindcss/vite'

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },

  ssr: true,

  modules: ['@nuxtjs/i18n', '@pinia/nuxt'],

  // @pinia/nuxt only auto-imports stores/*.js by default — extend the same
  // convention to modules/*/stores so a module's own store is just as
  // available as useApi() is, with no manual import needed.
  imports: {
    dirs: ['stores', 'modules/*/stores'],
  },

  css: ['~/assets/css/main.css'],

  // Tailwind v4 via its own Vite plugin, not the @nuxtjs/tailwindcss
  // community module — that module still pins Tailwind v3, which would
  // put the frontend on a different major version than the admin panel.
  vite: {
    plugins: [tailwindcss()],
  },

  // Bilingual UI strings — DB content translation is a separate concern,
  // see docs/LOCALIZATION.md. "no_prefix" keeps URLs English-slug-only,
  // per docs/FRONTEND_ROUTES.md §1 (no /bn or /en route duplication).
  i18n: {
    restructureDir: false, // keep locales at app/locales, matching docs/PROJECT_ARCHITECTURE.md §6
    langDir: 'app/locales',
    locales: [
      { code: 'bn', file: 'bn.json' },
      { code: 'en', file: 'en.json' },
    ],
    defaultLocale: process.env.NUXT_PUBLIC_DEFAULT_LOCALE || 'bn',
    strategy: 'no_prefix',
    detectBrowserLanguage: {
      useCookieValue: true,
      cookieKey: 'locale',
    },
  },

  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8000/api/v1',
      // Root of the Laravel app (no /api/v1) — needed for /sanctum/csrf-cookie,
      // which lives outside the versioned API. See useApi() and
      // docs/PROJECT_ARCHITECTURE.md §5.4.
      apiRoot: process.env.NUXT_PUBLIC_API_ROOT || 'http://localhost:8000',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000',
      analyticsId: process.env.NUXT_PUBLIC_ANALYTICS_ID || '',
    },
  },
})
