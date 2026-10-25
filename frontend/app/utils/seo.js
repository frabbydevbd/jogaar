/**
 * Small SEO helpers shared by pages — see docs/SEO_AND_TRACKING_DESIGN.md.
 */

/**
 * Canonical path for the current route: the path (which already carries
 * the /en prefix for English pages) plus only the query keys that really
 * change the page's content — so ?utm_source=… or ?fbclid=… never produce
 * a second canonical URL for the same page.
 */
export function canonicalPath(route, keepKeys = []) {
  const params = new URLSearchParams()
  for (const key of keepKeys) {
    const value = route.query?.[key]
    if (value === undefined || value === null || value === '') continue
    // Page 1 is the same page as no page parameter.
    if (key === 'page' && String(value) === '1') continue
    params.set(key, String(value))
  }
  const query = params.toString()
  return query ? `${route.path}?${query}` : route.path
}

/**
 * A meta description: whitespace collapsed, cut at a word boundary to fit
 * what search results show (~155 characters), and never empty — falls
 * back to `fallback` so a page can't blank out the site-wide default.
 */
export function seoDescription(text, fallback = '', max = 155) {
  const clean = String(text || '').replace(/\s+/g, ' ').trim()
  if (!clean) return fallback || undefined
  if (clean.length <= max) return clean
  const cut = clean.slice(0, max - 1)
  const lastSpace = cut.lastIndexOf(' ')
  return `${(lastSpace > max * 0.6 ? cut.slice(0, lastSpace) : cut).replace(/[\s,;:.।–—-]+$/, '')}…`
}

/**
 * schema.org BreadcrumbList for a page's trail. `items` are
 * `{ name, path }` with app paths that are already localized.
 */
export function breadcrumbJsonLd(siteUrl, items) {
  const base = siteUrl.replace(/\/$/, '')
  return {
    '@context': 'https://schema.org',
    '@type': 'BreadcrumbList',
    itemListElement: items
      .filter((item) => item && item.name)
      .map((item, index) => ({
        '@type': 'ListItem',
        position: index + 1,
        name: item.name,
        item: `${base}${item.path}`,
      })),
  }
}

/** A <script type="application/ld+json"> entry for useHead(). */
export function jsonLdScript(key, data) {
  return { key, type: 'application/ld+json', innerHTML: JSON.stringify(data).replace(/</g, '\\u003c') }
}
