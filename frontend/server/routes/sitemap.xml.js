/**
 * /sitemap.xml — built from the backend's GET /api/v1/sitemap (one request
 * for every public slug, see SitemapService) plus this app's own static
 * public pages. Cached for an hour so crawlers never hit the API per fetch.
 * See docs/FRONTEND_ROUTES.md §5.
 *
 * Only indexable public pages: no auth/account/submit pages, no /search
 * results, no individual builder profiles (left out by the API).
 *
 * Every page exists in both languages (i18n strategy prefix_except_default:
 * Bangla at /..., English at /en/...), so each is listed twice, and each
 * entry carries xhtml:link hreflang alternates for both plus x-default.
 */
const STATIC_PATHS = [
  '/',
  '/problems',
  '/solutions',
  '/categories',
  '/builders',
  '/faq',
  '/problem-pulse',
  '/can-you-solve-this',
  '/weekly-challenge',
]

// API section → page route. `how-it-works` is a CMS page with its own
// fixed route (pages/how-it-works.vue); every other CMS page lives under
// /pages/{slug} (pages/pages/[slug].vue) — mirrors layouts/default.vue.
const SECTION_PATHS = {
  problems: (slug) => `/problems/${slug}`,
  solutions: (slug) => `/solutions/${slug}`,
  categories: (slug) => `/categories/${slug}`,
  industries: (slug) => `/industries/${slug}`,
  locations: (slug) => `/locations/${slug}`,
  cms_pages: (slug) => (slug === 'how-it-works' ? '/how-it-works' : `/pages/${slug}`),
}

function escapeXml(value) {
  return value.replace(/[<>&'"]/g, (char) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', "'": '&apos;', '"': '&quot;' })[char])
}

const LOCALES = [
  { hreflang: 'bn-BD', prefix: '' },
  { hreflang: 'en', prefix: '/en' },
]

function localized(prefix, path) {
  return prefix ? (path === '/' ? prefix : `${prefix}${path}`) : path
}

// One <url> per language for `path`, each listing every language version.
function urlEntries(siteUrl, path, lastmod) {
  const alternates = [
    ...LOCALES.map(({ hreflang, prefix }) => `<xhtml:link rel="alternate" hreflang="${hreflang}" href="${escapeXml(siteUrl + localized(prefix, path))}"/>`),
    `<xhtml:link rel="alternate" hreflang="x-default" href="${escapeXml(siteUrl + path)}"/>`,
  ].join('')

  return LOCALES.map(({ prefix }) =>
    `  <url><loc>${escapeXml(siteUrl + localized(prefix, path))}</loc>${lastmod ? `<lastmod>${lastmod}</lastmod>` : ''}${alternates}</url>`,
  )
}

export default defineCachedEventHandler(
  async (event) => {
    const config = useRuntimeConfig(event)
    const siteUrl = config.public.siteUrl.replace(/\/$/, '')
    const response = await $fetch(`${config.public.apiBase}/sitemap`, { headers: { Accept: 'application/json' } })

    // Fail loudly rather than serve (and cache for an hour) a sitemap
    // holding only the static pages — crawlers retry a 5xx, but take an
    // incomplete sitemap at its word. Errors are never cached.
    if (response?.success !== true || typeof response.data !== 'object') {
      throw createError({ statusCode: 502, statusMessage: 'Sitemap source unavailable' })
    }

    const entries = STATIC_PATHS.flatMap((path) => urlEntries(siteUrl, path))

    for (const [section, toPath] of Object.entries(SECTION_PATHS)) {
      for (const { slug, updated_at: updatedAt } of response.data?.[section] ?? []) {
        entries.push(...urlEntries(siteUrl, toPath(encodeURIComponent(slug)), updatedAt))
      }
    }

    setHeader(event, 'Content-Type', 'application/xml; charset=utf-8')

    return [
      '<?xml version="1.0" encoding="UTF-8"?>',
      '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
      ...entries,
      '</urlset>',
      '',
    ].join('\n')
  },
  { name: 'sitemap', maxAge: 60 * 60 },
)
