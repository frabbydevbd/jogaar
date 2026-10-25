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

  // Plus Jakarta Sans — the homepage redesign's one typeface (Design canvas
  // "Jogaar Homepage Redesign") — plus Noto Sans Bengali for Bangla text, so
  // Bangla looks the same on every device instead of falling back to
  // whatever system font the phone has. One request; Google's unicode-range
  // subsets mean the Bengali files only download on pages that contain
  // Bangla. Loaded globally via app.head (no fonts module in this project).
  app: {
    head: {
      meta: [{ name: 'theme-color', content: '#134e6c' }],
      // Brand favicon set (public/): SVG for modern browsers, a 16/32/48
      // multi-size .ico fallback, the iOS home-screen icon, and a web
      // manifest pointing at the 192/512 PNGs for Android.
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico', sizes: '48x48' },
        { rel: 'apple-touch-icon', href: '/apple-touch-icon.png' },
        { rel: 'manifest', href: '/site.webmanifest' },
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        { rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap' },
      ],
    },
  },

  // Pre-compress the built JS/CSS (gzip + brotli) at build time; the Nitro
  // server then serves the compressed copy itself, so assets go out small
  // even if the reverse proxy in front has no compression configured (the
  // largest bundle is ~177 KB raw vs ~61 KB gzipped). HTML responses still
  // need proxy compression — see docs/DEPLOYMENT.md.
  nitro: {
    compressPublicAssets: true,
  },

  // Tailwind v4 via its own Vite plugin, not the @nuxtjs/tailwindcss
  // community module — that module still pins Tailwind v3, which would
  // put the frontend on a different major version than the admin panel.
  vite: {
    plugins: [tailwindcss()],
  },

  // Bilingual UI strings — DB content translation is a separate concern,
  // see docs/LOCALIZATION.md. Slugs stay English/ASCII in both languages;
  // only the /en prefix differs (docs/FRONTEND_ROUTES.md §1).
  i18n: {
    restructureDir: false, // keep locales at app/locales, matching docs/PROJECT_ARCHITECTURE.md §6
    langDir: 'app/locales',
    // `language` is the BCP-47 tag used for <html lang> and hreflang.
    locales: [
      { code: 'bn', language: 'bn-BD', file: 'bn.json' },
      { code: 'en', language: 'en', file: 'en.json' },
    ],
    defaultLocale: process.env.NUXT_PUBLIC_DEFAULT_LOCALE || 'bn',
    // One URL per language, so search engines can index both: Bangla at
    // /..., English at /en/... (with hreflang alternates — see
    // composables/useSiteHead.js and server/routes/sitemap.xml.js). The old
    // 'no_prefix' served both languages from one URL based on the browser,
    // so crawlers (no Accept-Language) only ever saw Bangla.
    strategy: 'prefix_except_default',
    // Only "/" ever redirects (to /en for an English browser or a saved
    // English choice). Every other URL serves exactly its own language,
    // and a crawler with no language preference always gets Bangla.
    detectBrowserLanguage: {
      useCookie: true,
      cookieKey: 'locale',
      redirectOn: 'root',
      alwaysRedirect: false,
      fallbackLocale: 'bn',
    },
  },

  runtimeConfig: {
    // Server-only. true on staging — server/routes/robots.txt.js then
    // disallows everything. Overridden at runtime by NUXT_ROBOTS_DISALLOW_ALL.
    robotsDisallowAll: false,
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8000/api/v1',
      // Root of the Laravel app (no /api/v1) — needed for /sanctum/csrf-cookie,
      // which lives outside the versioned API. See useApi() and
      // docs/PROJECT_ARCHITECTURE.md §5.4.
      apiRoot: process.env.NUXT_PUBLIC_API_ROOT || 'http://localhost:8000',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000',
      // GA4 / GTM / Meta Pixel IDs are not env vars — they're managed in the
      // admin panel (Site Settings), see docs/SEO_AND_TRACKING_DESIGN.md.
    },
  },
})
