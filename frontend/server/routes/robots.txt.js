/**
 * Environment-aware robots.txt (replaces the old static public/robots.txt,
 * which couldn't carry an absolute Sitemap URL). Set
 * NUXT_ROBOTS_DISALLOW_ALL=true on staging so it never gets indexed — see
 * docs/FRONTEND_ROUTES.md §5 and docs/DEPLOYMENT.md.
 */
const PRIVATE_PATHS = [
  '/account/',
  '/profile',
  '/login',
  '/register',
  '/forgot-password',
  '/reset-password',
  '/problems/submit',
  '/search',
]

export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event)
  const siteUrl = config.public.siteUrl.replace(/\/$/, '')

  const lines = config.robotsDisallowAll
    ? ['User-agent: *', 'Disallow: /']
    : ['User-agent: *', ...PRIVATE_PATHS.map((path) => `Disallow: ${path}`), '', `Sitemap: ${siteUrl}/sitemap.xml`]

  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8')

  return lines.join('\n') + '\n'
})
