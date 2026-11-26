// Read-only smoke tests: each one guards a bug that actually happened (see
// the comment on each). Nothing here creates data.
import { expect, test } from '@playwright/test'

/** Fail the test on any uncaught page error. */
function trackErrors(page) {
  const errors = []
  page.on('pageerror', (e) => errors.push(e.message))
  return errors
}

const problemLinks = (page) => page.locator('main a[href^="/problems/"]:not([href="/problems/submit"])')

test('home renders with the hero and the "what do you get" section', async ({ page }) => {
  const errors = trackErrors(page)
  const response = await page.goto('/')
  expect(response.status()).toBe(200)
  await expect(page.locator('#top h1')).toBeVisible()
  await expect(page.locator('#why-share')).toBeVisible()
  expect(errors).toEqual([])
})

// Was: an out-in page transition dropped quick navigations — the URL
// changed but the list never rendered.
test('menu navigation right after landing renders the problems list', async ({ page, isMobile }) => {
  test.skip(isMobile, 'header nav links are desktop-only')
  await page.goto('/')
  await page.locator('header a[href="/problems"]').first().click()
  await expect(page).toHaveURL(/\/problems$/)
  await expect(problemLinks(page).first()).toBeVisible()
})

// Was: every page repeated all of its server-side GET requests in the
// browser during hydration (9 extra on the homepage).
test('no API request is repeated in the browser on first load', async ({ page }) => {
  const calls = []
  page.on('request', (r) => { if (r.url().includes('/api/v1/')) calls.push(r.url()) })
  await page.goto('/')
  await page.waitForLoadState('networkidle')
  expect(calls).toEqual([])
})

// Was: one URL served either language, so search engines only saw Bangla.
test('each language has its own URL with hreflang alternates', async ({ page }) => {
  await page.goto('/problems')
  await expect(page.locator('html')).toHaveAttribute('lang', 'bn-BD')
  await expect(page.locator('link[rel=alternate][hreflang=en]')).toHaveAttribute('href', /\/en\/problems$/)
  await expect(page.locator('link[rel=alternate][hreflang=x-default]')).toHaveAttribute('href', /\/problems$/)

  await page.goto('/en/problems')
  await expect(page.locator('html')).toHaveAttribute('lang', 'en')
  await expect(page.locator('link[rel=canonical]')).toHaveAttribute('href', /\/en\/problems$/)
  // Every internal link on an English page stays in English.
  await expect(page.locator('main a[href^="/en/problems/"]').first()).toBeVisible()
  const hrefs = await page.locator('main a[href^="/"]').evaluateAll((links) => links.map((a) => a.getAttribute('href')))
  expect(hrefs.length).toBeGreaterThan(0)
  for (const href of hrefs) expect(href).toMatch(/^\/en\//)
})

test('a problem page has one h1 and breadcrumb structured data', async ({ page }) => {
  await page.goto('/problems')
  const href = await problemLinks(page).first().getAttribute('href')
  await page.goto(href)
  await expect(page.locator('h1')).toHaveCount(1)
  const jsonLd = await page.locator('script[type="application/ld+json"]').allTextContents()
  expect(jsonLd.some((j) => JSON.parse(j)['@type'] === 'BreadcrumbList')).toBe(true)
})

test('an unknown problem is a real 404', async ({ page }) => {
  const response = await page.goto('/problems/this-problem-does-not-exist')
  expect(response.status()).toBe(404)
})

// A guest can fill the form; submitting sends them to log in, and what they
// typed is still there when they come back.
test('guest submission keeps the draft through the login redirect', async ({ page }) => {
  await page.goto('/problems/submit')
  await page.waitForLoadState('networkidle')
  await page.fill('#submit-title', 'E2E draft title')
  await page.fill('#submit-description', 'Something that keeps going wrong every single day.')
  await page.locator('#submit-title').evaluate((el) => el.form.requestSubmit())
  await expect(page).toHaveURL(/\/login\?redirect=/)

  await page.goto('/problems/submit')
  await expect(page.locator('#submit-title')).toHaveValue('E2E draft title')
  await page.evaluate(() => localStorage.clear())
})

// Phone sign-in must stay invisible until the server has an SMS provider.
test('login shows phone sign-in only when the server enables it', async ({ page, request }) => {
  const api = (process.env.E2E_API_BASE || 'http://localhost:8002/api/v1') + '/site-settings'
  const enabled = (await (await request.get(api)).json()).data.phone_login_enabled === true
  await page.goto('/login')
  await expect(page.locator('[role=tablist]')).toHaveCount(enabled ? 1 : 0)
  if (!enabled) await expect(page.locator('#login-email')).toBeVisible()
})

test('sitemap and robots.txt are served', async ({ request }) => {
  const sitemap = await request.get('/sitemap.xml')
  expect(sitemap.status()).toBe(200)
  expect(await sitemap.text()).toContain('xhtml:link')

  const robots = await (await request.get('/robots.txt')).text()
  expect(robots).toContain('Disallow: /en/account/')
  expect(robots).toMatch(/Sitemap: .*\/sitemap\.xml/)
})
