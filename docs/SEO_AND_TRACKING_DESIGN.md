# Jogaar Bangladesh — SEO & Tracking (GA4 / GTM / Meta Pixel)

**Status: IMPLEMENTED (Phase 5.38).** Site-wide SEO defaults and third-party tracking (Google Analytics 4, Google Tag Manager, Meta Pixel), configured from the admin panel — no `.env` change or redeploy to add, change or remove an ID.

This is separate from, and does not replace, the first-party product analytics in `docs/ANALYTICS_DESIGN.md` (`analytics_events`, admin `/analytics`). That system answers "what happened in the product"; this one feeds marketing tools (traffic sources, ad attribution, retargeting audiences). `ANALYTICS_DESIGN.md` §2's "no external tracking" was the scope of *that* phase; adding these tools was a later, explicit user request.

## 1. Audit before this phase

- Per-page `useSeoMeta`/`useHead` already existed on every public page (title, description, OG/Twitter on detail pages, canonical on most), plus `sitemap.xml` and `robots.txt` (Phase 5.37) and branded social cards (`SOCIAL_CARDS_DESIGN.md`).
- Missing: `<html lang>`, a title template (sub-pages had bare titles like "FAQ"), a site-wide default description / share image, `og:site_name`/`og:locale`, a default canonical on pages that didn't set one, search-engine verification tags, any structured data.
- `NUXT_PUBLIC_ANALYTICS_ID` existed in `frontend/.env.example` and `nuxt.config.js` but nothing read it. Removed in favour of the admin setting.
- No CSP header anywhere (backend or Nuxt), so the vendor scripts need no allowlisting. **If a CSP is ever added**, it must allow `www.googletagmanager.com`, `*.google-analytics.com`, `connect.facebook.net`, `www.facebook.com`, plus the inline snippets (nonce or hash).

## 2. Data — `settings` table

`docs/DATABASE_DESIGN.md` §10's original `settings` sketch, built as sketched: `key` (unique), `value` (JSON), `group`, `updated_by` (FK → users, `nullOnDelete`). There's no generic "any key" API. `App\Services\SiteSettingService::KEYS` is the fixed allowlist, and unknown keys in a request are ignored:

| Key | Group | Format |
|---|---|---|
| `site_name`, `site_name_bn` | seo | ≤ 60 chars |
| `default_meta_description`, `default_meta_description_bn` | seo | ≤ 300 chars |
| `default_og_image_url` | seo | http(s) URL |
| `twitter_handle` | seo | `@handle`, saved with the `@` whether typed or not |
| `social_profile_urls` | seo | list of ≤ 10 http(s) URLs |
| `google_site_verification` | seo | `[A-Za-z0-9_-]{10,100}` |
| `bing_site_verification`, `facebook_domain_verification` | seo | `[A-Za-z0-9]{10,64}` |
| `gtm_container_id` | tracking | `GTM-[A-Z0-9]{4,12}` |
| `ga4_measurement_id` | tracking | `G-[A-Z0-9]{4,16}` |
| `meta_pixel_id` | tracking | 8–20 digits |
| `google_client_id` | auth | `<digits>-<id>.apps.googleusercontent.com`. Turns on "Sign in with Google" (login/register pages). Public by nature, since Google's button ships it to the browser. No client secret is used: the backend only verifies ID tokens (`POST /auth/google`) |

`SiteSettingService::all()` is cached forever under `site_settings` and forgotten on every update, because the public frontend reads it on every SSR request.

## 3. Why these values are public, and why the formats are strict

Every key above ends up in the page HTML. A GA4/GTM/Pixel ID or a verification token is visible to anyone who opens the page source, so `GET /api/v1/site-settings` is public and unauthenticated. **Never add a real secret here** (a Meta Conversions API access token, a GA4 Measurement Protocol API secret) without first splitting the public endpoint's output from the admin one.

The IDs are interpolated into inline `<script>` snippets. The format rules in `UpdateSiteSettingsRequest` (whitespace stripped and the GA/GTM prefix uppercased before validation) are therefore also what keeps script-breaking input out. The frontend store (`app/stores/siteSettings.js`) re-checks the same three formats and treats a malformed ID as "not set", so a bad row written outside the API still can't reach a `<script>`. JSON-LD escapes `<` as `<`, so an admin-entered site name can't close its `<script>` tag.

## 4. API

- `GET /api/v1/site-settings`: public. Every allowlisted key, `null` when unset.
- `GET /api/v1/admin/site-settings`: admin. Same shape.
- `PUT /api/v1/admin/site-settings`: admin. A partial update, so only the keys sent change; `null` or an empty list clears a key. Returns the full map.

## 5. Frontend

- **`plugins/site-settings.js`** awaits `useSiteSettingsStore().fetchSettings()` once per SSR request, the same pattern as `plugins/auth.js`. On the client the store arrives hydrated, so there's no second request. A failed fetch leaves the store empty: the site renders with its built-in defaults and loads no trackers. It never errors.
- **`composables/useSiteHead.js`**, called once from `app.vue`. Everything here is a default; a page's own `useSeoMeta`/`useHead` is registered later and wins on the same tag (verified: problem detail keeps `og:type=article`, its social-card image and its own canonical).
  - `<html lang>` follows the render locale.
  - Title template: `"{page} | {site name}"`. A title that already contains the site name (the homepage's) is left as is.
  - Default `description`, `og:site_name`, `og:type=website`, `og:locale` (`bn_BD`/`en_US`), `og:url`, `og:image`, and `twitter:card`/`twitter:site`.
  - `og:title`/`og:description` are deliberately not defaulted. Facebook and X fall back to the page's own title and description, which are more accurate than a site-wide default.
  - Default canonical = site URL + path, without the query string. List pages that need their query in the canonical already set their own.
  - Verification metas: `google-site-verification`, `msvalidate.01`, `facebook-domain-verification`.
  - JSON-LD on `/` only: `Organization` (with `sameAs` from `social_profile_urls`) + `WebSite` with a `SearchAction` pointing at `/search?q=`.
  - Vendor loader snippets, each only when its ID is set. GTM's `<noscript>` iframe goes right after `<body>`; the Pixel's `<noscript>` image is included too.
- **`plugins/tracking.client.js` + `composables/useTracking.js`**, the single place that talks to `gtag`/`dataLayer`/`fbq`. Every call is a no-op for any tool that isn't configured.

### Page views in an SPA

Each tool's own automatic page view is turned off: GA4 is configured with `send_page_view: false`, and the Pixel gets `fbq.disablePushState = true`. `tracking.client.js` then sends exactly one page view per route on Nuxt's `page:finish` hook, initial load included. `page:finish` runs right after Nuxt flushes the new page's `<head>` (`nuxt/dist/head/runtime/install-client-head.js`), so `document.title` is already the new page's title. Verified in headless Chrome: load `/`, SPA-navigate to `/faq`, go back. That produced 3 GA4 `page_view`, 3 GTM `virtual_page_view` and 3 Pixel `PageView`, each with the right path and title, with no duplicated snippets after hydration.

- GA4: `gtag('event', 'page_view', {page_location, page_path, page_title})`.
- GTM: `dataLayer.push({event: 'virtual_page_view', page_location, page_path, page_title})`. In the container, fire page-view tags on a **Custom Event trigger `virtual_page_view`**, not the built-in "All Pages" or "History Change" triggers, or SPA navigations will be missed or double-counted.
- Pixel: `fbq('track', 'PageView')`.

**Use GA4 directly or through GTM, not both.** If the GTM container also has a GA4 tag for the same property, every page view is counted twice. The admin form shows a warning when both IDs are set; it doesn't block saving, because a container may hold only non-GA tags.

### Conversion events

Sent from the store action's success branch, so every UI path that calls the action is covered:

| Event (GA4 / GTM `event`) | Params | Where | Meta Pixel |
|---|---|---|---|
| `sign_up` | `method: 'email'` | `auth.register()` | `CompleteRegistration` (standard) |
| `login` | `method: 'email'` | `auth.login()` | custom |
| `problem_submitted` | — / `source: 'draft'` | `problems.submitProblem()`, legacy `problems.submitForReview()` | custom |
| `problem_validated` | `problem_id, signal_type, with_budget` | `problems.validate()` — "I have this problem too" / "I need a solution" / "I'd pay" | custom |
| `problem_validation_removed` | `problem_id, signal_type` | `problems.retractValidation()` | custom |
| `build_commitment` / `build_commitment_removed` | `problem_id` | `problems.commitToBuild()` / `retractBuildCommitment()` | custom |
| `comment_posted` | `problem_id, is_reply` | `problems.postComment()` | custom |
| `evidence_added` | `problem_id, evidence_type, with_file` | `problems.addEvidence()` | custom |
| `problem_reported` | `problem_id, reason` | `problems.reportProblem()` | custom |
| `solution_created` | `problem_id` | `solutions.createSolution()` | custom |
| `solution_submitted` | — | `solutions.submitForReview()` | custom |
| `solution_signal` | `solution_id, signal_type, with_price` | `solutions.addSignal()` | custom |
| `solution_signal_removed` | `solution_id, signal_type` | `solutions.retractSignal()` | custom |
| `solution_feedback_submitted` | `solution_id` | `solutions.submitFeedback()` | custom |
| `share` | `method` (facebook/linkedin/x/whatsapp/copy_link/native), `content_type`, `item_id` | `ShareButtons.vue` | custom |
| `share_image_downloaded` | `content_type, item_id, theme, with_photo, with_name, method` (download/native_share) | `ShareButtons.vue` ← `ShareCardStudio.vue` | custom |
| `search` | `results_count` | `pages/search.vue` (client-side, once per distinct query — re-mounting for the same query, e.g. a language switch, is not counted again) | `Search` (standard) |
| `language_switched` | `language` | `layouts/default.vue` | custom |

`sign_up`/`login` are GA4's own recommended event names. The Pixel gets a standard event only where one genuinely fits; everything else is `trackCustom`, which can be turned into a custom conversion in Events Manager. No personal data goes into event params: no email, name, phone or free text — `search` deliberately sends only `results_count`, not the query (note the query is still part of `page_location` on the search page's own `page_view`, as with any URL).

## 6. Admin

`/site-settings` ("Site Settings" in the nav) is one form in three sections: SEO defaults, ownership verification, tracking. Each field shows its own 422 message (the messages say what each ID looks like). Changes are live on the next page load.

## 7. Deliberately not built

- **Consent banner / Google Consent Mode.** Not legally required for a Bangladesh-only audience today. Add it before targeting EU/UK visitors; it would sit in `useSiteHead()` (consent defaults before the loaders) and gate `useTracking()`.
- **Server-side Meta Conversions API / GA4 Measurement Protocol.** Both need a real secret, which would need the public/admin split from §3 first.
- **JSON-LD on problem/solution detail pages** (`FRONTEND_ROUTES.md` §5 listed this as a want). Google's fitting types (`DiscussionForumPosting`, `Article`) require an `author`, but the submitter's identity is deliberately never exposed (`ProblemResource`'s `is_own_problem` comment). Naming the site as author would be the misleading markup that requirement itself rules out.
- **`hreflang` alternates.** There's one URL per resource with no bn/en URL split (`FRONTEND_ROUTES.md` §1), so there's nothing to alternate between.
- **Tracking in the admin panel.** It's an internal tool, and no tracker is loaded there.

## 8. SEO pass (2026-10-25)

An audit (Googlebot user agent against every sitemap URL) found gaps; fixed as follows.

- **One URL per language.** i18n strategy is now `prefix_except_default` (Bangla `/...`, English `/en/...`) — see `docs/LOCALIZATION.md` §1. Every page links its `bn-BD`, `en` and `x-default` (Bangla) versions via `hreflang` (`useSiteHead.js`); `<html lang>` is the BCP-47 tag (`bn-BD`/`en`); `og:locale:alternate` names the other language. `sitemap.xml` lists every page in both languages (each `<url>` with three `xhtml:link` alternates); `robots.txt` disallows the private pages under `/en/` too.
- **Canonicals.** Built with `utils/seo.js` `canonicalPath(route, keepKeys)`: the path (keeping `/en`) plus only content-changing query keys — list pages keep their filters/`page` (never `page=1`), every other page keeps none, so `?utm_*`/`?fbclid` never create a second canonical. Category/industry/location/builder pages previously hard-coded the Bangla path, which would have canonicalised every English page to its Bangla twin.
- **Page language.** Problem detail now uses `title_bn`/`description_bn` on Bangla pages (title, description, `og:*`, `<h1>`, body); CMS pages use their Bangla title and the start of the Bangla body on Bangla pages, since `meta_title`/`meta_description` are English-only fields.
- **Descriptions.** `seoDescription()` collapses whitespace, cuts at a word boundary to ~155 characters, and never returns empty (an empty value used to blank out the site-wide default — 18 category/industry pages had no description at all). List pages, the FAQ, and category/industry/location pages have their own descriptions (`seo.*` strings; the admin's own category/industry description wins when present).
- **Titles.** Category/industry/location titles carry the page type (`"{name} problems"`, `"{name} industry problems"`, `"Problems in {name} District"`) so "Healthcare" (category vs industry) and "Dhaka" (division vs district) no longer share a title. The title template skips the site name when a title already contains either brand spelling.
- **Headings.** `/problems`, `/solutions`, `/categories`, `/builders` had no `<h1>`; each now has a visually hidden one (design unchanged).
- **Structured data.** `BreadcrumbList` on problem, solution, category, industry and location pages (`breadcrumbJsonLd()`); `FAQPage` on `/faq`; the homepage `Organization`/`WebSite` graph now also renders on `/en`. Problems carry no `Article`/`DiscussionForumPosting` schema on purpose: both require an author, and a problem's submitter is never public.
- **Production:** `NUXT_PUBLIC_SITE_URL` must be the real public origin (see `docs/DEPLOYMENT.md`) — canonicals, hreflang, `og:url`, sitemap and robots all build absolute URLs from it.
