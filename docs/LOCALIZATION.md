# Jogaar Bangladesh — Localization

Two independent concerns, never conflated:

1. **UI strings** — labels, buttons, nav, validation messages, static microcopy.
2. **Database content** — problems, categories, industries, CMS, FAQs — has dedicated `_bn` columns.

Default language across the entire platform: **Bangla (`bn`)**.

## 1. UI Strings (Frontend)

- `@nuxtjs/i18n` for the Nuxt app, locales `bn` (default, `bn-BD`) and `en`, strategy **`prefix_except_default`** (changed from `no_prefix` on 2026-10-25 for SEO): Bangla lives at `/...`, English at `/en/...`, so each language has its own indexable URL. Under `no_prefix` one URL served either language depending on the browser, so crawlers (which send no `Accept-Language`) only ever saw Bangla. `detectBrowserLanguage` only acts on `/` (`redirectOn: 'root'`): a saved `locale` cookie or an English browser is redirected to `/en`; every other URL serves exactly its own language. Internal links go through `$localePath()` (templates) / `useLocalePath()` (scripts, middleware), so English pages link to English pages. Each page carries `hreflang` alternates (`bn-BD`, `en`, `x-default` → Bangla) from `composables/useSiteHead.js`, and `sitemap.xml` lists both versions with `xhtml:link` alternates.
- Category/industry/location names in templates go through `$ln(item)` (`plugins/localized-name.js`): `name_bn` on Bangla pages, falling back to `name`. Never print `item.name` directly for these — it showed English names on Bangla pages in 12 places before 2026-10-25.
- Translation files: `frontend/app/locales/bn.json`, `frontend/app/locales/en.json`. Flat, namespaced keys (`home.hero_title`, `problem.submit_cta`). Current top-level namespaces: `profile`, `problems`, `solutions`, and (Phase 5.7) `auth` (login/register forms), `nav` (header/layout), `home` (homepage).
- The language switcher (Phase 5.7, `layouts/default.vue`) calls `@nuxtjs/i18n`'s own `setLocale()` — with per-language URLs it navigates to the same page in the other language (`/problems/x` ⇄ `/en/problems/x`) and writes the `locale` cookie itself, so no custom composable or cookie code exists.
- Tone: plain language, no startup jargon. E.g. `problem.validate_cta.bn` = "এই সমস্যাটা কি আপনারও হয়?" not a literal translation of "Validate Market Opportunity".
- Language switcher persists choice in a cookie (`locale`), read on SSR so the first render is already correct (no flash of wrong language).

## 2. UI Strings (Admin)

Admin panel UI is **English-only for the initial production version** (internal tool, small team) — no i18n library is installed there yet, consistent with not adding dependencies before there's a real need. The architecture stays ready for future Bangla admin localization without a rewrite:

- Admin components keep user-facing strings as plain literal text directly in templates (no ad hoc concatenation/interpolation tricks), so a later mechanical pass to wrap them in `vue-i18n`'s `$t()` is a find-and-replace, not a redesign.
- `admin/src/locales/` exists as an empty, reserved directory (see PROJECT_ARCHITECTURE.md §6) so the eventual `bn.json` has an obvious home.
- Revisit only when a real requirement appears (e.g. non-English-speaking admins are onboarded) — do not install `vue-i18n` speculatively.

## 3. Database Content

- Every user/public-facing content table carries paired columns: `title`/`title_bn`, `description`/`description_bn`, `name`/`name_bn`, etc. (see DATABASE_DESIGN.md for the full list — `problems`, `categories`, `industries`, `locations`, `tags`, `cms_pages`, `faqs`).
- API Resources always return both language variants; the frontend selects the active one client-side (`item[locale === 'bn' ? 'title_bn' : 'title']`, wrapped in a small `localized(field, item)` helper) — no `?locale=` query param needed, which also keeps responses cacheable regardless of viewer language.
- Content authors (users submitting problems, admins editing CMS) fill both fields; AI structuring (AI_ARCHITECTURE.md §4) can propose both `title`/`description` and their `_bn` counterparts from a Bangla or English raw submission, since raw submissions may arrive in either language or mixed ("Banglish").

## 4. Backend (Laravel)

- `config/app.php` `locale` = `bn`, `fallback_locale` = `en`.
- Laravel localization (`lang/bn/*.php`, `lang/en/*.php`) used for: validation error messages, notification text, transactional email content — anything Laravel generates itself, as opposed to DB content.
- Locale for backend-generated messages (e.g. a validation error) is resolved from the authenticated user's `preferred_locale`, or an `Accept-Language`/`X-Locale` header from the frontend for guests.

## 5. Persistence Rules

- Logged-in users: `users.preferred_locale` is authoritative, set on registration (defaults `bn`) and editable in `/account/settings`.
- Guests: cookie-based, set by the language switcher, read by both Nuxt SSR and sent as a header to the Laravel API for message localization.

## 6. SEO Implications

Each resource has exactly one URL (FRONTEND_ROUTES.md §1), so there is no `hreflang` alternate pair to maintain. The tradeoff this accepts: a crawler with no locale cookie sees the default (`bn`) rendering of a page. This is an intentional, explicit choice favoring simple, non-duplicated URLs over per-language indexing — revisit only if organic English-language discoverability becomes a measured problem.
