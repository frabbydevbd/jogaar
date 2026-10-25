# Jogaar Bangladesh — Admin Panel Module Map (Vue 3 / Vite)

Internal tool, English-only UI, SPA behind auth (`role` in `admin`,`super_admin`). Optimized for clarity and speed of moderation, not visual polish.

## 1. Route Map

| Route | Module | Notes |
|---|---|---|
| `/login` | Auth | admin login; guest-only, router-guarded — **implemented** (Phase 5.10, see §5.1) |
| `/` | Dashboard | KPI overview — **implemented** (Phase 5.15, see §2). Renders directly, not a redirect (the previous `redirect: '/problems'` is gone) — nothing depended on that redirect (no test referenced it) and this is the route the original route map itself always specified |
| `/problems` | Problems | list, filter by status/category/industry — **implemented** |
| `/problems/:id` | Problem detail/edit | review raw submission, evidence, reports, builder commitments (read-only); approve/reject/archive/feature/merge-into-duplicate — **all implemented** (see §3) |
| `/categories` | Categories | list, search, filter by status/parent — **implemented** |
| `/categories/new`, `/categories/:id` | Category form (create/edit) | incl. parent picker (root categories only) — **implemented** |
| `/industries` | Industries | list, search, filter by status — **implemented** |
| `/industries/new`, `/industries/:id` | Industry form (create/edit) | **implemented** |
| `/locations` | Locations | list, search, filter by status/type — **implemented** |
| `/locations/new`, `/locations/:id` | Location form (create/edit) | type-dependent parent picker (division→none, district→division, upazila→district) — **implemented** |
| `/tags` | Tags | CRUD, merge duplicates |
| `/users` | Users | list, search (name/email), filter (role/status), sort by created_at — **implemented** |
| `/users/:id` | User detail | view + activate/deactivate + change role — **implemented**; activity/submissions/validations panels arrive once Problems exists |
| `/builders` | Builders | list, verify |
| `/builders/:id` | Builder detail | |
| `/solutions` | Solutions | list, filter by status — **implemented** (Phase 5.9) |
| `/solutions/:id` | Solution detail | description/links, signal counts + `would_pay` prices (read-only), feedback list with hide/unhide, publish/reject/archive — **implemented** (Phase 5.9); see §3.4 |
| `/problem-reports` | Reports | open/reviewed/dismissed queue for `problem_reports` — **implemented** |
| `/cms/pages` | CMS Pages | **implemented** (Phase 5.17) — list+status filter, create/edit form, status toggle (draft/published), no delete; mirrors the Category admin module exactly. See `docs/API_DOCUMENTATION.md` §10.6 |
| `/cms/faqs` | FAQs | **implemented** (Phase 5.17) — list+status filter, create/edit form (question/answer bn+en, category text field, sort_order), status toggle (active/inactive), no delete |
| `/site-settings` | Site Settings | **implemented** (Phase 5.38): one form with SEO defaults (site name, default description bn+en, share image, X handle, social profile URLs), search-engine/Meta ownership verification tokens, GTM / GA4 / Meta Pixel IDs, and the Google OAuth client ID that turns on "Sign in with Google". Warns when both GTM and GA4 are set. See `docs/SEO_AND_TRACKING_DESIGN.md` and `docs/API_DOCUMENTATION.md` §10.6c |
| `/settings` | Settings | scoring weights, feature flags: still not built (would be new allowlisted keys in the same `settings` table) |
| `/analytics` | Analytics | **implemented** (Analytics Foundation & Product Analytics phase) — see §2a |
| `/problem-challenges` | Can You Solve This? curation | **implemented** — list+status filter, create/edit form (problem id, optional title/intro bn+en overrides, optional schedule window, sort_order), status toggle (active/inactive), no delete; mirrors the FAQ admin module exactly. See `docs/API_DOCUMENTATION.md` §10.6a, `docs/CAN_YOU_SOLVE_THIS_DESIGN.md` |
| `/weekly-challenges` | Weekly Challenge curation | **implemented** — list+status filter, create/edit form (problem id, required title/description bn+en, required week_start/week_end, sort_order), status toggle (draft/active/archived), no delete; mirrors the FAQ admin module exactly. Overlapping *active* challenges are rejected server-side. See `docs/API_DOCUMENTATION.md` §10.6b, `docs/WEEKLY_CHALLENGE_DESIGN.md` |
| `/admin-users` | Admin Management | manage admin accounts, roles |
| `/audit-log` | Audit Log | read-only history of admin actions |

## 2. Dashboard KPIs — implemented (Phase 5.15, live-computed subset)

`GET /api/v1/admin/dashboard` (admin-only) returns exactly the KPIs computable from data that already exists, with no new table, no cache, no analytics infrastructure — every number is a plain `COUNT`/`GROUP BY` query run live on every request (docs/PROBLEM_OPPORTUNITY_DESIGN.md §12's "dynamic aggregation, revisit only if a real load problem is observed" posture, extended here from Problem validation summaries to the whole dashboard):

**Built**: `total_users`, `total_problems`, `problems_by_status` (draft/pending_review/published/rejected/archived, all five keys always present), `validated_problems` (`COUNT(DISTINCT problem_id)` on `problem_validations` — problems with at least one signal, never the raw row count, same double-counting caution as `unique_validators` in §"Problem Intelligence"/Phase 5.12), `validation_totals` (have_problem/need_solution/willing_to_pay, extending `ProblemValidationService::summary()`'s own GROUP BY pattern unscoped to one problem), `unique_builders` (`COUNT(DISTINCT user_id)` on `problem_builders`), `solutions_by_status` (same five-key shape as problems), `top_categories`/`top_locations` (top 5 by published-problem count each).

**Deliberately not built, and why** (this is the original wishlist's remainder, not silently dropped):
- **Page views** — not on this `/dashboard` endpoint specifically (it stays a fixed, no-date-range snapshot); page views/searches/lifecycle-event trends now live on the separate, date-ranged `/analytics` page instead — see §2a, built in the Analytics Foundation & Product Analytics phase.
- **Problem submissions (as a time-series/velocity metric) and "trending problems"** — `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §6 already concluded velocity/trend metrics need a dedicated `(problem_id, created_at)` index and real evidence of demand before being built; this phase doesn't reintroduce them. (A plain, non-trending `total_problems`/`problems_by_status` count is still shown — only the *rate-of-change* framing is deferred. `/analytics` shows new-problems-in-range as a plain count, still never a trend/ranking.)
- **`analytics_daily_stats` table + Redis caching** — §12 of the same design doc rules out both a persisted snapshot and a cache layer at this stage; every KPI here is computed fresh instead. `/analytics` (§2a) follows the identical rule — live queries over `analytics_events`, no precomputed rollup table.
- **"Need solution"/"would pay" as separate top-level KPIs** — folded into `validation_totals` (they're two of its three keys) rather than duplicated as standalone numbers.
- **Solutions "count only"** — shown as `solutions_by_status`, a strict superset of a single count.

## 2a. Analytics — implemented (Analytics Foundation & Product Analytics phase)

`GET /api/v1/admin/analytics` (admin-only), a separate page/endpoint from `/dashboard` above — date-ranged (`?days=7|30|90`, default 30) product-usage metrics, not an all-time snapshot. See `docs/ANALYTICS_DESIGN.md` for the full event model and approved event list.

**Built**: `total_users` (all-time, matching `/dashboard`'s own field)/`new_users`/`active_users` (distinct users triggering any tracked event in range); `new_problems`/`problems_submitted_for_review`/`published_problems`; `validations`/`builder_commitments` (each `{created, retracted}`); `new_solutions`/`solutions_submitted_for_review`/`published_solutions`; `solution_signals`/`solution_feedback` (each `{created, retracted}`/`{created, deleted}`); `comments` (`{created, deleted}`); `problem_views`/`solution_views`/`problem_searches`/`solution_searches`.

**Architecture**: a new `analytics_events` table (`docs/DATABASE_DESIGN.md` §9), written to directly from the existing `ProblemService`/`SolutionService`/`ProblemValidationService`/`ProblemBuilderService`/`SolutionSignalService`/`SolutionFeedbackService`/`ProblemCommentService` at each approved lifecycle point, plus `ProblemController`/`SolutionController`'s own `index()`/`show()` for search/view events — no Event/Listener layer introduced (none existed in this codebase before this phase). `AnalyticsService::record()` swallows any write failure (`report()`, never thrown) so analytics recording can never break the action it's attached to.

**Deliberately not built**: any opportunity/traction/quality/builder/user score, trending/ranking/leaderboard, `analytics_daily_stats` table, Redis/caching, external analytics service, public analytics endpoint, per-user activity timeline, raw search-term exposure. See `docs/ANALYTICS_DESIGN.md` §7 for the full deferred list.

## 3. Problem Review Workflow — implemented (Phase 4B)

Backend: `GET/PUT /api/v1/admin/problems*` (API_DOCUMENTATION.md §10.3), gated by `auth:sanctum` + `admin`. Full rationale in `docs/PROBLEM_DOMAIN_DESIGN.md`.

`ProblemDetail.vue` is a thin orchestrator over its sub-components (`modules/problems/components/`), each reading `useProblemsStore().current` and calling the store's own actions — exactly the split recommended ahead of time, since this is the one screen in the admin panel genuinely too complex for one file:

1. **`ProblemRawSubmission.vue`** — `raw_submission`, read-only, always visible.
2a. **`ProblemSuggestions.vue`** — shown only when the submitter picked "Others" for category and/or location: per suggestion, an editable name/name_bn/parent (+ type for locations)/optional slug form with **Approve & create**, an **Or use existing** picker, and **Dismiss**. Approving force-refreshes `stores/common.js` so the new option appears in every select at once. The Problems list shows a "suggestion" badge on such rows.
3. **`ProblemStructuredData.vue`** — the editable structured fields (title/title_bn, description/description_bn, category, industry, location, frequency, severity, current_workaround) — `PUT .../problems/{id}`.
4. **`ProblemEvidenceList.vue`** — existing evidence (visible/hidden), a hide/unhide toggle per item, and a form to add new evidence as the admin.
5. **`ProblemReportsList.vue`** — reports filed against this problem (read-only summary; full triage happens in the `/problem-reports` queue, §3.3).
6. **`ProblemBuilders.vue`** (Phase 4F.4) — supply-side "I'm building this" commitments, read-only: total count, each committed builder's name, and their optional `note` — visible to admins only, never the public (`docs/BUILDER_DOMAIN_DESIGN.md` §11). No admin action exists here — no remove/edit/approve/reject — visibility only, same as evidence/reports are otherwise moderated through their own dedicated actions, not this panel.
6a. **`ProblemComments.vue`** (Phase 5.20) — all comments including hidden ones, top-level with their replies nested one level, with a hide/unhide toggle per comment (mirrors `ProblemEvidenceList.vue`'s status-toggle interaction) — no delete action here; only the comment's own author can delete it, via the public endpoint. See `docs/COMMENT_DOMAIN_DESIGN.md` §11.
7. **`ProblemModerationPanel.vue`** — status actions, gated by the problem's current status: **Approve & Publish**, **Reject** (with a required reason), and **Merge into Duplicate** (Phase 5.18 — prompts for the canonical problem's id, a plain number input, no search/autocomplete picker) while `pending_review`; **Archive** and a **Feature/Unfeature** toggle (Phase 5.18 — independent of lifecycle status, not gated by a state machine) while `published`; nothing while `draft`/`rejected`/`archived` (no admin action is defined for a still-`draft` problem in this phase — the owner submits it first).

Structuring is fully manual: the admin (or the owner, while still `draft`/`pending_review`) fills the structured fields by hand from the raw submission, and no edit ever touches `raw_submission`. (An AI structuring pipeline existed until 2026-10-15 and was removed as unneeded.)

**Implemented (Phase 5.18)**: Feature toggle (`PUT /admin/problems/{id}/featured`, only while `published`) and Merge-into-duplicate (`POST /admin/problems/{id}/merge`, only while `pending_review`, rejects self-merge/duplicate chains) — see `docs/PROBLEM_DOMAIN_DESIGN.md`'s Phase 5.18 status note and `docs/API_DOCUMENTATION.md` §10.3.

**Still not implemented**: Opportunity score breakdown — those columns don't exist yet (needs an opportunity pipeline + `settings` weights). A redirect from a merged problem's old slug to its canonical, a search/autocomplete picker for the canonical problem also remain deferred (Phase 5.18 built the minimum the design doc's own workflow calls for, nothing more).

## 3.3 Reports Queue — implemented (Phase 4B)

`/problem-reports` (`modules/reports/`, a separate module from `modules/problems/` since it's a cross-problem queue, not scoped to one problem being reviewed): a filterable-by-status table (open/reviewed/dismissed) with a link back to each report's problem, and **Mark reviewed**/**Dismiss** actions on open reports. Backend: `GET/PUT /api/v1/admin/problem-reports*`.

## 3.1 User Management (implemented — backend + minimal admin UI)

Backend: `GET/PUT /api/v1/admin/users*` (API_DOCUMENTATION.md §10.1), gated by `auth:sanctum` + the `admin` middleware.

- **List** (`/users`): paginated table — name, email, role, status, created_at. Search box (name/email), role filter, status filter. No relationship data loaded (no problems/submissions yet).
- **Detail** (`/users/:id`): the same fields plus two actions — "Activate/Deactivate" and a role `<select>` (user/admin/super_admin).
- **Role change rules the UI must respect** (already enforced server-side, but the UI should reflect them rather than let an admin hit a 403/422):
  - Only a `super_admin` can grant or revoke the `super_admin` role — a plain `admin`'s role `<select>` should not offer `super_admin` as an option at all.
  - The last active `super_admin` cannot be demoted or deactivated — disable both actions on that one row (the API returns `422` with a clear message if attempted anyway; the UI should surface it, not just prevent the click).
- Deactivating a user does **not** delete them — there is no delete action in this step.

## 3.2 Core Reference Data — Categories, Industries, Locations (implemented)

Backend: `GET/POST/PUT /api/v1/admin/{categories,industries,locations}*` (API_DOCUMENTATION.md §10.2). Same list/detail/status pattern as Users, plus a create/edit form per entity (`CategoryForm.vue`, `IndustryForm.vue`, `LocationForm.vue` — one component handles both create and edit, switching on whether an `id` prop is present).

- **List** screens: paginated table, search (name/name_bn), status filter, plus an entity-specific filter — Categories filters by parent, Locations filters by type.
- **Category form**: name, name_bn, slug (optional, auto-generated), description, description_bn, icon, parent (a `<select>` of *root categories only* — the two-level cap means anything else is rejected server-side anyway; see DATABASE_DESIGN.md), status, sort_order.
- **Location form**: name, name_bn, slug (optional), **type** (division/district/upazila), and a parent `<select>` whose options change with type — hidden entirely for `division` (no parent allowed), populated with divisions for `district`, with districts for `upazila`. Changing type client-side clears the previously-selected parent, since a parent valid for one type is never valid for another.
- No delete action anywhere in this step — same deactivate-instead-of-delete convention as Users.
- These three modules are also where `components/ui/StatusBadge.vue` and `components/ui/Pagination.vue` were extracted (see §4) — Users' list/detail views were retrofitted to use them too, so there's exactly one status-pill and one pagination implementation across the whole admin panel.

## 3.4 Solutions — implemented (Phase 5.9)

Backend: `GET /api/v1/admin/solutions*`, `POST /admin/solutions/{id}/{publish,reject,archive}`, `PUT /admin/solutions/{id}/feedback/{feedbackId}/status` (API_DOCUMENTATION.md §6), gated by `auth:sanctum` + `admin`. Full domain rationale in `docs/SOLUTION_DOMAIN_DESIGN.md` and `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md`.

`SolutionsList.vue` (`/solutions`) follows the exact `ProblemsList.vue`/`ReportsList.vue` pattern — paginated table (title, problem link, owner, status as plain text, submitted/published dates), a status `<select>` filter only (no search box — `SolutionService::listAdmin()` doesn't support one server-side, so none was added client-side), reuses `components/ui/Pagination.vue`. Status is rendered as plain text, **not** `StatusBadge.vue` — that component is a binary active/inactive pill used only by Users/Categories/Industries/Locations; Solution's five-value lifecycle (`draft`/`pending_review`/`published`/`rejected`/`archived`) mirrors Problem's own, which also renders its status as plain text/a plain span rather than `StatusBadge.vue`, for the same reason.

`SolutionDetail.vue` (`/solutions/:id`) is a thin orchestrator, matching `ProblemDetail.vue`'s own structure, over three sub-components (`modules/solutions/components/`):
1. **`SolutionSignalSummary.vue`** — read-only aggregate signal counts (`interested`/`would_use`/`used`/`would_pay`) and the admin-only `would_pay_prices` list (plain amounts, never attached to a user identity, per `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §10). No action exists here — signals have no moderation surface at all.
2. **`SolutionFeedbackModeration.vue`** — the full feedback list including hidden records, author `{name, email}`, and a per-row Hide/Unhide toggle — mirrors `ProblemEvidenceList.vue`'s exact status-toggle interaction (button label flips, `confirm:true` only on the hide direction). No dedicated `/admin/solutions/{id}/feedback` queue route was built — moderation stays on this same detail screen, mirroring how Builder visibility (§3 item 6) and this section's own earlier "visibility lives on the existing detail response" precedent already established.
3. **`SolutionModerationPanel.vue`** — status-gated actions: **Publish** and **Reject** while `pending_review`; **Archive** while `published`; nothing otherwise. Mirrors `ProblemModerationPanel.vue`'s exact gating logic — **with one confirmed divergence**: `SolutionService::reject()` accepts no reason parameter at all (`solutions` has no `rejection_reason` column, a deliberate Phase 5.2 decision — see `docs/SOLUTION_DOMAIN_DESIGN.md` §12), so unlike `ProblemModerationPanel.vue`'s reject flow, no reason input exists here; adding one would silently discard whatever the admin typed.

No new authentication/router guard was added — like every other admin route, `/solutions*` has no client-side route guard (none exists anywhere in this router; access control is entirely the backend's `admin` middleware, returning `403` for an authenticated non-admin). Confirmed this matches the existing, universal pattern rather than an oversight specific to this module.

## 4. Component Conventions

Full convention (module structure, Pinia, Tailwind, API layer, UI kit decision) is documented once, in [PROJECT_ARCHITECTURE.md §7](./PROJECT_ARCHITECTURE.md#7-frontend-conventions) — this section only notes admin-specific application of it.

- Tailwind utility classes on plain HTML; no component library installed (§7.7 — revisit only if a screen's complexity genuinely outgrows plain markup).
- `components/ui/StatusBadge.vue` and `components/ui/Pagination.vue` are the two genuinely shared pieces, used by all four list/detail modules (Users, Categories, Industries, Locations). They were extracted once a *second* module needed the same pattern, not before (§3.1 originally deferred this — Core Reference Data is what crossed the threshold). A generic `DataTable` was deliberately **not** built: each module's columns differ enough (Users: role/email; Categories: parent/sort_order; Locations: type/parent) that a slot-based generic table would need more conditional complexity than the plain per-module `<table>` markup it would replace.
- **Pinia owns list/detail/save state and the API calls that produce it** (Phase 4A.1 refactor — see PROJECT_ARCHITECTURE.md §7.0/§7.2): each of Users/Categories/Industries/Locations/Problems/Reports has its own `modules/<name>/stores/<name>.js`, plus `modules/auth/stores/auth.js` (current admin user) and `stores/common.js` (active categories/industries/locations, for any read-only lookup — including the Problems list/detail filters and pickers, §3). Views no longer call the API client directly — they call store actions and render store state. List/filter *input* state (search box, status/role/type filters, current page) still stays local `ref`/`reactive` in the view that owns it — only the fetch itself moved into the store.
- `modules/problems/` (several sub-components, §3) and, as of Phase 5.9, `modules/solutions/` (`SolutionModerationPanel.vue`/`SolutionSignalSummary.vue`/`SolutionFeedbackModeration.vue`, §3.4) are the two modules with their own `components/` folder — every other module's views stayed simple enough to be self-contained. `confirm:true` is used for publish/reject/archive and for hiding evidence/feedback (§7.5/§7.6 of PROJECT_ARCHITECTURE.md), matching the status-toggle pattern from Users/Categories/Industries/Locations.

## 5. Authorization

- Role-based to start: `admin` (day-to-day moderation) vs `super_admin` (settings, admin user management, audit log).
- Enforced server-side — route-level via the `admin` middleware (`EnsureUserIsAdmin`), action-level (e.g. the super-admin-role rules in §3.1) inside the relevant Service class (`UserService` for user management). The admin UI hides actions the current role can't perform, but the API is the authoritative gate regardless of what the UI shows.

### 5.1 Login page & router guard — implemented (Phase 5.10)

`/login` (`modules/auth/views/Login.vue`) — email + password, calls the existing `authStore.login()`. On success:
- If the authenticated account is **not** `admin`/`super_admin` (`authStore.isAdmin` false), the session is immediately logged back out (`authStore.logout()`) and a plain "This account does not have access to the admin panel." message is shown — the account itself authenticated correctly, it just isn't one with admin access, so it isn't left sitting in an authenticated-but-unauthorized state.
- Otherwise, redirects to `?redirect=` if it's a same-origin relative path (absolute/protocol-relative URLs rejected, falls back to `/`) — mirrors the public frontend's `pages/login.vue` `safeRedirectTarget()` logic exactly (Phase 5.7), adapted to Vue Router.

`router/index.js` gains a global `router.beforeEach` guard — **one blanket rule**, not per-route meta, because every registered route except `/login` genuinely requires an authenticated admin (confirmed by reading the full route list, not assumed): resolves `authStore.fetchUser()` once if not already `loaded`, then redirects a guest/non-admin to `/login?redirect=<intended path>` for any non-login route, and redirects an authenticated admin away from `/login` to `/` (a non-admin who reached `/login` while already authenticated on the admin panel's own session — independent of the public frontend's session since 2026-10-03, `docs/PROJECT_ARCHITECTURE.md` §5.6 — is deliberately **not** redirected away, to avoid a loop against the rule above — they can still use the login form to sign in as a different, admin account).

**This is a UX/routing correctness fix, not a new security boundary** — `/api/v1/admin/*`'s existing `auth:sanctum` + `admin` middleware (confirmed via live testing: `401` for a guest, `403` for an authenticated non-admin) remains the only real enforcement; the guard only stops the SPA from rendering a view it already knows will fail its own API calls.

**`fetchUser()` ownership moved from `App.vue`'s `onMounted` into the guard** — the two were not reliably ordered (Vue Router's initial navigation isn't tied to when the root component finishes mounting), so resolving the session in both places risked a race and a duplicate `/auth/me` call. The guard is now the single place that decides "has the session been resolved yet"; `App.vue` no longer calls `fetchUser()` itself.

`App.vue` hides the header/`AppNav.vue` chrome on the `/login` route (`v-if` keyed off the route name) — a login screen inside the same nav shell as the app it's gating was the wrong UX. `AppNav.vue` gained a Logout link (visible only when authenticated) that calls `authStore.logout()` then navigates to `/login`.
