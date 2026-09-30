# Jogaar Bangladesh — Public Frontend Route Map (Nuxt 4)

## 1. URL Structure

**One URL per resource, no language-prefixed duplicate routes.** Language is a rendering concern (see LOCALIZATION.md), not a routing concern.

- URLs use **English, ASCII, SEO-friendly slugs** regardless of the viewer's language:
  ```
  /problems
  /problems/ecommerce
  /problems/online-return-management
  /categories/ecommerce
  /builders/some-builder
  ```
- `slug` columns (`problems`, `categories`, `industries`, `locations`, `tags`) are always generated from the English name/title (or admin-curated), never from the Bangla text — see DATABASE_DESIGN.md.
- The visitor's language (bn default, en optional) is resolved from a `locale` cookie / the logged-in user's `preferred_locale` and controls which content fields (`title` vs `title_bn`, etc.) and which UI strings render — the URL itself never changes when the language is switched.
- This deliberately avoids `/en/...`-style duplicate route trees: one canonical URL per problem/category/etc., simpler sitemap, no split link equity between a bn and en version of the same page.

## 2. Route Map

| Route | Page | Auth | Notes |
|---|---|---|---|
| `/` | Homepage | public | **implemented** (Phase 5.7) — minimal hero + CTA (`/problems`, `/problems/submit`) + latest 3 published problems via the existing `GET /problems` endpoint (`per_page:3`, its own default sort already gives newest-first — no new API). No search/stats/trending/categories in this phase |
| `/problems` | Problem list | public | **implemented** — filters: search (bilingual, multi-word AND), category (hierarchy-inclusive), industry, location (hierarchy-inclusive, grouped by division/district/upazila); pagination UI; self-referencing canonical URL (Phase 4E, `docs/PROBLEM_DISCOVERY_DESIGN.md`). Validation-signal filters (tag, "would pay") remain deferred |
| `/problems/[slug]` | Problem detail | public | **implemented** — structured fields, evidence, report action, community validation buttons (Phase 4C), builder commitment count/names/toggle (Phase 4F.3, `docs/BUILDER_DOMAIN_DESIGN.md`), a "Solutions" section listing the latest 5 published Solutions plus an authenticated "I have a solution" creation form (Phase 5.3, `SolutionsSection.vue`, `docs/SOLUTION_DOMAIN_DESIGN.md` §15). Comments arrive with a later phase |
| `/problems/submit` | Submit a problem | required | **implemented** — simple textarea-first form (`raw_submission` only; structuring happens after submission, not in this form). Auth-gated via `middleware: ['auth']` as of Phase 5.7 (see §4) — previously an in-page `onMounted` check |
| `/categories` | Category list | public | **implemented** (Phase 5.13) — SSR-fetched via the existing `GET /categories` (flat, active-only; no server-side root filter exists, so root categories — `parent_id === null` — are derived client-side, per this phase's own frontend-only scope), each root linking to `/categories/[slug]` with its subcategories listed inline. No `/industries` or `/locations` list page — not planned; Industry/Location are reached via `/problems`'s filter dropdowns and `/search` |
| `/categories/[slug]` | Category detail | public | **implemented** (Phase 5.13) — name/name_bn, description/description_bn, icon, parent link (if any), active subcategories as links; problems within category via `GET /problems?category_id=` (hierarchy-inclusive server-side — a root category's page already includes its subcategories' problems, `docs/PROBLEM_DISCOVERY_DESIGN.md` §8), reusing `ProblemCard.vue`/`Pagination.vue`. `404` for a missing/inactive slug. SEO-indexable (title/description/canonical) |
| `/industries/[slug]` | Industry detail | public | **implemented** (Phase 5.13) — same pattern as Category detail, minus the parent/subcategory hierarchy (Industry is flat — no `parent_id`); problems via `GET /problems?industry_id=` |
| `/locations/[slug]` | Location detail | public | **implemented** (Phase 5.13) — same pattern, with a parent link (division/district/upazila — `LocationResource`'s own `parent`), no child-location list (`GET /locations/{slug}` doesn't include `children` — see `docs/API_DOCUMENTATION.md` §5); problems via `GET /problems?location_id=`, hierarchy-inclusive server-side (a division's page already includes its districts'/upazilas' problems, `docs/PROBLEM_DISCOVERY_DESIGN.md` §8) |
| `/builders` | Builder directory | public | **implemented** (Phase 5.16, minimal/no-new-table — see `docs/BUILDER_DOMAIN_DESIGN.md`'s "Phase 5.16 status" note) — SSR-fetched paginated list, each row linking to `/builders/[id]`, showing name + commitment count only |
| `/builders/[id]` | Builder profile | public | **implemented** (Phase 5.16) — name + their published-only committed-problems list (reuses `ProblemCard.vue`); no bio/skills/projects — no such fields exist, by design (§3 of the design doc); `404` for a user with zero commitments |
| `/builders/register` | Become a builder | required | **not implemented, by design** — no such flow exists; a Builder is just a `User` who committed via the existing per-problem toggle on the Problem detail page, not a role or a registration step (`docs/BUILDER_DOMAIN_DESIGN.md` §3) |
| `/solutions/[slug]` | Solution detail | public | **implemented** (Phase 5.3; signal/feedback UI added Phase 5.8) — flat URL, not nested under `/problems/[slug]`, matching the same flat-URL convention this page already uses despite Problem belonging to a category (§1); see `docs/SOLUTION_DOMAIN_DESIGN.md`. Published-only (`404` otherwise); localized title/description (`title_bn`/`description_bn` in `bn` locale, falling back to `title`/`description`); website/demo links shown only when present; no ratings/votes/"solved" badge. `SolutionSignalButtons.vue` (four toggle signals + aggregate counts + `would_pay` price input, hidden for the solution's own owner), `SolutionFeedbackList.vue` (public-anonymous/owner-named feedback, "showing latest N of total"), `SolutionFeedbackForm.vue` (submit/edit/delete own feedback, `<details>`-toggle, hidden for guests/owner) — see `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §18. No `/solutions` browse/search page in this phase |
| `/search` | Search results | public | **implemented** (Phase 5.11; links updated Phase 5.13) — `?q=`, SSR-fetched (same pattern as `/problems`), results grouped by type (Problems via `ProblemCard.vue`; Categories/Industries/Locations as simple linked list items, now linking to their real `/categories/[slug]`, `/industries/[slug]`, `/locations/[slug]` detail pages built in Phase 5.13 — the earlier `/problems?category_id=`/etc. fallback is gone). Empty/loading states; "N more — refine your search" note when a group is capped (default 10 per type via `GET /search`). Header search box added to `layouts/default.vue`, submitting to `/search?q=` |
| `/how-it-works` | Static explainer | public | CMS-backed |
| `/faq` | FAQ | public | CMS-backed |
| `/pages/[slug]` | Generic CMS page | public | terms, privacy, about |
| `/login` | Login | guest only | **implemented** (Phase 5.7) — email + password; `middleware: ['guest']` (see §4); on success redirects to `?redirect=` if it's a same-origin relative path (absolute/protocol-relative URLs rejected, falls back to `/`), else `/` |
| `/register` | Register | guest only | **implemented** (Phase 5.7) — name, email, password, password_confirmation; `middleware: ['guest']`; `AuthenticationService::register()` starts a session immediately (`Auth::login()` + session regenerate), so a successful register logs the user in the same as login, same redirect rule |
| `/forgot-password` | Password reset request | guest only | **implemented** (Phase 5.14) — `middleware: ['guest']`; email field; always shows the same generic success message regardless of whether the email has an account (no enumeration side-channel in the UI, matching the backend's identical-response guarantee — `docs/API_DOCUMENTATION.md` §2); link to `/login` |
| `/reset-password` | Password reset form | guest only | **implemented** (Phase 5.14) — `middleware: ['guest']`; reads `token`/`email` straight from the query string (from the emailed link) and passes them directly to the API, no redirect-safety treatment needed since they're never used for navigation; new password + confirmation fields. Does not auto-login (Laravel's reset doesn't start a session) — on success, redirects to `/login?reset=success`, which shows a success banner |
| `/profile` | Your profile | required | **implemented** — `ProfileCard.vue`/`ChangePasswordCard.vue`, `pages/profile.vue`. Auth-gated via `middleware: ['auth']` as of Phase 5.7 (previously its own `onMounted` check, now removed entirely — nothing else on this page needs the fetch) |
| `/account` | User dashboard | required | not implemented yet — `/account/problems` exists standalone; a hub linking it, validations, and a builder-profile shortcut arrives once there's more than one `/account/*` page to link to |
| `/account/problems` | My submitted problems | required | **implemented** — list (any status) + detail/edit/submit-for-review/delete/evidence, `pages/account/problems/`. Auth-gated via `middleware: ['auth']` as of Phase 5.7 (see §4) — previously an in-page `onMounted` + `authStore.fetchUser()` check, now replaced since the middleware fully covers the same case; the page's own `onMounted` keeps only its data fetch |
| `/account/solutions` | My submitted solutions | required | **implemented** (Phase 5.3) — list (any status), `pages/account/solutions/index.vue`, same auth-gate pattern as `/account/problems` |
| `/account/solutions/[id]` | My solution detail/edit | required | **implemented** (Phase 5.3) — edit while `draft`/`rejected`, submit-for-review (`draft`\|`rejected` → `pending_review`), delete while `draft` only; `pages/account/solutions/[id].vue`, mirrors `/account/problems/[id]` exactly |
| `/account/notifications` | Notifications | required | |
| `/account/settings` | Profile settings | required | incl. language preference |
| `/404` | Not found | public | |

## 3. Global Navigation

Primary nav: Problems, Categories, Builders, How It Works, Submit Problem.
Utility actions: Search, Submit Problem CTA, Login/Register (or account menu), Language switcher.

**Implemented (Phase 5.7)**: `layouts/default.vue`, applied globally via `<NuxtLayout>` in `app.vue`. Header: site name link (`/`), primary nav (Problems, Submit a Problem — Categories/Builders/How It Works not implemented yet, omitted rather than linking to a page that doesn't exist), a bn/en language toggle (`useI18n().setLocale()`, no new composable — see §4), and an auth area: guest → Login/Register links; authenticated → a click-toggled dropdown (name + Profile/My Problems/My Solutions/Logout), no new UI library. Categories/Builders/Search/How-It-Works links remain deferred to whenever those pages themselves are built.

## 4. Composables & Stores

Full frontend convention (module structure, Pinia, API layer) is in [PROJECT_ARCHITECTURE.md §7](./PROJECT_ARCHITECTURE.md#7-frontend-conventions). Status here:

- `useApi()` — **implemented** (`app/composables/useApi.js`) — thin `$fetch` wrapper against the Laravel API; cookie + CSRF, not a token (see PROJECT_ARCHITECTURE.md §5) — handles the standard success/error envelope.
- `useAuthStore()` — **implemented** (`app/modules/auth/stores/auth.js`) — a Pinia store, not a composable: current user, `isAuthenticated`/`isAdmin`, `fetchUser`/`login`/`register`/`logout` (`register()` added Phase 5.7, mirrors `login()` exactly — `AuthenticationService::register()` starts a session server-side, so a successful register logs the user in immediately, no separate follow-up call needed).
- `plugins/auth.js` — **implemented** (Phase 5.7) — calls `authStore.fetchUser()` once per request (SSR) / once per app boot (client) if not already loaded, resolving the current session into app state before any route middleware runs (Nuxt's plugin-then-middleware ordering) — this is the "GET /auth/me called both during SSR and client-side" flow `PROJECT_ARCHITECTURE.md` §5.4 step 5 already documented as the intended design, just not wired up until this phase. Confirmed working during SSR (an authenticated hard-refresh of `/account/problems` renders the page directly, no redirect) — relies on the existing Origin-header SSR fix in `useApi.js` (Phase 4F.3), unmodified by this phase.
- `middleware/auth.js` / `middleware/guest.js` — **implemented** (Phase 5.7) — named (not global) route middleware, applied per-page via `definePageMeta({ middleware: [...] })`. `auth` redirects a guest to `/login?redirect=<current path>`; `guest` redirects an already-authenticated user away from `/login`/`/register` to `/`. Both only *read* `authStore.isAuthenticated` — the fetch itself is the plugin's job, not repeated here. Applied to `/profile`, `/problems/submit`, `/account/problems{,/[id]}`, `/account/solutions{,/[id]}` (`auth`) and `/login`, `/register` (`guest`); each of those five auth-gated pages had its own in-page `onMounted` login-required check removed (the data-fetching part of `onMounted` stays, only the auth check was redundant). Embedded actions that aren't full pages (`ValidationButtons.vue`, `BuilderCommitment.vue`, `SolutionsSection.vue`) keep their existing inline "please log in" message rather than switching to middleware (they're conditionally-shown widgets on an otherwise-public page, not a route to gate) — but the message now links to `/login?redirect=<current path>` instead of being static text.
- The redirect-target validation (same-origin relative paths only; absolute and protocol-relative `//host` URLs rejected, falling back to `/`) lives inline in `pages/login.vue`/`pages/register.vue` — not a shared composable, since only those two pages need it and the task's own instruction was to avoid inventing new abstractions for a 3-line check.
- `useCommonStore()` — **implemented** (`app/stores/common.js`) — a Pinia store: `fetchCategories()`/`fetchIndustries()`/`fetchLocations({ type, parentId })` (list fetches), plus (Phase 5.13) `fetchCategoryBySlug()`/`fetchIndustryBySlug()`/`fetchLocationBySlug()` (single-item detail, each a `current*` slot, same convention as `problemsStore.fetchProblem()`/`solutionsStore.fetchSolution()`), each a no-op if that data (or that exact locations filter) is already loaded. Consumed by the Problems module (`pages/problems/index.vue`'s category filter) and by `/categories`, `/categories/[slug]`, `/industries/[slug]`, `/locations/[slug]` (Phase 5.13). See API_DOCUMENTATION.md §5 and PROJECT_ARCHITECTURE.md §7.3.
- `useProblemsStore()` — **implemented** (`app/modules/problems/stores/problems.js`) — `fetchProblems`/`fetchProblem`/`submitProblem`/`reportProblem` (public) plus `fetchMyProblems`/`fetchMyProblem`/`updateMyProblem`/`deleteMyProblem`/`submitForReview`/`addEvidence` (own data, `/my/problems*`). See PROBLEM_DOMAIN_DESIGN.md §17.
- Locale switching — **no custom composable needed**: `@nuxtjs/i18n`'s own `useI18n()` + its cookie-based locale detection already cover this (see LOCALIZATION.md §1); a wrapping `useLocale()` composable would just be indirection around it.
- Community validation signals — **implemented** (Phase 4C), no separate composable: `useProblemsStore()` gained `validate()`/`updateValidationBudget()`/`retractValidation()` actions, called from `ValidationButtons.vue`. See `docs/PROBLEM_VALIDATION_DESIGN.md`.

## 5. SEO Requirements (per page)

- Dynamic `<title>` and meta description per problem/category/industry/location/CMS page (via `useSeoMeta`), reflecting the current render locale's content fields.
- Single canonical URL per resource (no bn/en URL duplication, so no `hreflang` alternates are needed — there is exactly one indexable page per problem/category/etc.). Response `Content-Language` header and `og:locale` meta reflect whichever language actually rendered.
- Open Graph + Twitter card metadata.
- `sitemap.xml` generated from published problems, categories, industries, locations, CMS pages (Nuxt server route or scheduled generation).
- `robots.txt` static, environment-aware (disallow all on staging).
- JSON-LD structured data on problem detail pages (`Question`/`Article`-style, whichever fits without being misleading).

## 6. Rendering Strategy

- SSR for all public-facing content pages (SEO-critical): homepage, problem list/detail, category/industry/location pages, CMS pages.
- Client-only interactivity islands for validation buttons, comments, search-as-you-type — hydrated on top of SSR HTML.
- Account pages (`/account/*`) can be CSR-only (behind auth, not SEO-relevant) to reduce SSR load.
