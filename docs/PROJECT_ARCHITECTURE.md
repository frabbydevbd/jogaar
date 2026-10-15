# Jogaar Bangladesh — Project Architecture

## 1. Purpose

Jogaar Bangladesh is a Bangladesh-focused **Problem Intelligence, Problem Validation, and Builder Discovery** platform.

Lifecycle:

```
Real Problem → AI Processing → Structured Problem → Community Validation
  → Problem Intelligence → Builder Discovery → Solution → Early Users → Feedback
```

## 2. System Topology

Three independently deployable applications share one Laravel REST API, all under one root domain so cookie-based auth works (see §5):

```
┌─────────────────────┐      ┌──────────────────────┐
│  Public Frontend     │      │  Admin Panel          │
│  Nuxt 4 / Vue 3 (SSR)│      │  Vue 3 / Vite (SPA)   │
│  jogaar.com          │      │  admin.jogaar.com     │
└──────────┬───────────┘      └───────────┬───────────┘
           │  fetch, credentials: include  │  fetch, credentials: include
           └───────────────┬──────────────┘
                            ▼
                 ┌─────────────────────┐
                 │  Laravel 13 API     │
                 │  api.jogaar.com     │
                 │  /api/v1/*          │
                 │  /api/v1/admin/*    │
                 │  Sanctum (session)  │
                 └──────────┬──────────┘
                             │
        ┌───────────────────┼───────────────────┐
        ▼                   ▼                    ▼
   ┌─────────┐        ┌───────────┐        ┌───────────┐
   │  MySQL  │        │  Redis    │        │  Queue    │
   │         │        │  cache +  │        │  Workers  │
   │         │        │  sessions │        │           │
   └─────────┘        └───────────┘        └─────┬─────┘
                                                    ▼
                                          ┌────────────────────┐
                                          │ AI Providers         │
                                          │ OpenAI / Gemini /    │
                                          │ Claude (via adapter) │
                                          └────────────────────┘
```

No app talks directly to the database except Laravel. The Nuxt frontend and Vue admin panel are pure API consumers, authenticated via shared-domain session cookies, never bearer tokens.

## 3. Technology Stack

| Layer | Stack | Notes |
|---|---|---|
| Public frontend | Nuxt 4, Vue 3, JavaScript (no TS), SSR | mobile-first, bilingual UI |
| Admin panel | Vue 3, Vite, JavaScript (no TS) | SPA, internal use, English UI initially |
| Backend | Laravel 13, PHP, MySQL, Redis, Laravel Queue, Sanctum | REST API only, session-cookie auth |
| AI | Provider-agnostic adapter (OpenAI / Gemini / Claude) | swappable per config, always async |

No TypeScript anywhere. No heavy UI framework unless a real need emerges. No search engine installed in Phase 1 (MySQL full-text behind an abstraction — see §8).

## 4. Backend Request Flow (standard, non-negotiable)

```
Route → Controller → Form Request → Service → Model → API Resource → JSON Response
```

- **Controllers** are thin: validate via Form Request injection, delegate to a Service, return a Resource.
- **Services** hold business logic (one service class per module, e.g. `ProblemService`, `AiProcessingService`, `SearchService`).
- **Form Requests** hold validation + authorization gating for the request shape.
- **Policies** hold authorization for model-level actions (edit, publish, delete).
- **Models** hold relationships, scopes, casts, and simple derived accessors — not business logic.
- **Resources** hold API output shape, including bilingual field selection.

Explicitly **not used** unless a concrete need arises: repository layer, DTOs, use-case classes, action classes, domain layer, CQRS, event sourcing. No package is added to `composer.json`/`package.json` without a stated reason.

Example (matches required style):

```php
public function store(StoreProblemRequest $request)
{
    $problem = $this->problemService->create($request->validated());

    return new ProblemResource($problem);
}
```

## 5. Authentication Architecture

**Mechanism:** Laravel Sanctum, **SPA cookie-based session authentication** for both the public Nuxt frontend and the Vue admin panel. No bearer tokens, no tokens in `localStorage`/`sessionStorage`, anywhere.

### 5.1 Why cookie-based, and the domain requirement

Sanctum's SPA mode relies on the browser's own cookie jar plus Laravel's `web` session guard — it never hands the frontend a token to store or attach manually. This requires the frontend(s), admin panel, and API to share a **root domain**, so the browser will attach the session cookie to requests across all three:

| App | Production domain |
|---|---|
| Public frontend (Nuxt) | `jogaar.com` |
| Admin panel (Vue) | `admin.jogaar.com` |
| API (Laravel) | `api.jogaar.com` |

All three share the registrable domain `jogaar.com`, so a session cookie scoped to `.jogaar.com` (leading dot) is sent by the browser to all of them. This is a same-site relationship (not cross-site), so `SameSite=Lax` cookies work correctly without resorting to `SameSite=None`.

### 5.2 Laravel-side configuration

```
SESSION_DRIVER=redis
SESSION_DOMAIN=.jogaar.com
SESSION_SECURE_COOKIE=true          # false only in local dev over http
SESSION_SAME_SITE=lax
SANCTUM_STATEFUL_DOMAINS=jogaar.com,admin.jogaar.com
CORS: supports_credentials=true, allowed_origins=[https://jogaar.com, https://admin.jogaar.com]
```

- `SANCTUM_STATEFUL_DOMAINS` lists the frontend origins Sanctum treats as "first-party" — requests from these origins are authenticated via session cookie instead of requiring an API token.
- CORS `allowed_origins` must be an explicit list (never `*`) because `supports_credentials=true` forbids a wildcard origin.
- Session cookie (`laravel_session`) is `HttpOnly`, `Secure`, `SameSite=Lax`. The CSRF cookie (`XSRF-TOKEN`) is **not** `HttpOnly` — the frontend must be able to read it to echo it back as a header (see §5.4).

### 5.3 Local development

Real subdomains aren't needed locally — cookies are host-scoped, not port-scoped, so `SESSION_DOMAIN=localhost` lets `localhost:3000` (Nuxt), `localhost:5173` (admin), and `localhost:8000` (API) share one session cookie. `SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:5173` and CORS origins listing those two exact origins. `SESSION_SECURE_COOKIE=false` locally (plain HTTP).

### 5.4 Exact flow — Nuxt → Laravel API

1. Before the first state-changing request (login, or app boot), the client calls `GET https://api.jogaar.com/sanctum/csrf-cookie` with `credentials: 'include'`. Laravel responds with `Set-Cookie: XSRF-TOKEN=...` (readable) and `Set-Cookie: laravel_session=...` (httpOnly).
2. The client reads the `XSRF-TOKEN` cookie value and sends it back as header `X-XSRF-TOKEN` on every subsequent `POST`/`PUT`/`PATCH`/`DELETE` request — this satisfies Sanctum's CSRF check (`EnsureFrontendRequestsAreStateful` + `VerifyCsrfToken`). `GET` requests need no CSRF header.
3. Login: `POST https://api.jogaar.com/api/v1/auth/login` with `credentials: 'include'`, header `X-XSRF-TOKEN`, body `{email|phone, password}`. Laravel authenticates against the `web` guard, regenerates the session, and returns the updated session cookie.
4. **SSR wrinkle (Nuxt-specific):** during server-side rendering, the Nitro server makes the API call itself (server-to-server), so the browser's cookies are **not** attached automatically. The Nuxt server must read the incoming request's `Cookie` header and forward it explicitly on any SSR-time API call (e.g. fetching the current user for `useAuth()`, or any authenticated page data). Client-side (post-hydration) requests need no manual cookie forwarding — the browser attaches them itself.

   **Correction found during Phase 4F.3**: forwarding the `Cookie` header alone is *not* sufficient. Sanctum's `EnsureFrontendRequestsAreStateful::fromFrontend()` only activates session/CSRF handling when the request also carries an `Origin` or `Referer` header matching a configured stateful domain — and a real browser's top-level navigation frequently sends neither (Origin is mostly an XHR/CORS/form-submission header; Referer is only sent when navigating *from* another page). Without one, every SSR-time request resolves as a guest regardless of a valid forwarded session cookie — silently affecting every "is the current viewer authenticated" field computed during SSR (`is_own_problem`, `my_signals`, `am_building`, and `GET /auth/me` itself). `useApi.js`'s SSR branch now also sets `Origin: config.public.siteUrl` (Nuxt's own known public URL, already exactly what `SANCTUM_STATEFUL_DOMAINS` expects) alongside the forwarded cookie — a two-line fix in the one file this auth flow already goes through, not a new mechanism.
5. `GET /api/v1/auth/me` is called both during SSR (with forwarded cookie) and client-side to resolve the current session into app state (a Pinia store or a `useState` composable).
6. Logout: `POST /api/v1/auth/logout` (with `X-XSRF-TOKEN`, `credentials: 'include'`) invalidates the server-side session; the response clears the cookie.
7. Session expiration: governed by `SESSION_LIFETIME`. When expired, any API call returns `401`; the frontend's API composable catches this globally and redirects to `/login`, clearing local auth state.

### 5.5 Exact flow — Vue Admin → Laravel API

Same mechanism, simpler because the admin panel is a pure client-side SPA (no SSR, no manual cookie forwarding):

1. On app boot, call `GET https://api.jogaar.com/sanctum/csrf-cookie` (`credentials: 'include'`).
2. Login `POST /api/v1/auth/login` with `X-XSRF-TOKEN` header + `credentials: 'include'`.
3. All subsequent requests from the browser automatically carry the session + CSRF cookies; the admin API wrapper just needs `credentials: 'include'` and to echo `XSRF-TOKEN` as `X-XSRF-TOKEN` on mutating requests (axios does both by default when configured with `withCredentials: true` and `withXSRFToken: true`; a hand-rolled `fetch` wrapper must do it explicitly).
4. `/api/v1/admin/*` routes additionally pass through an `EnsureUserIsAdmin` middleware checking `auth()->user()->role`. A non-admin authenticated user (e.g. a regular public-site user) gets `403`, not `401`.
5. Logout and session expiration behave identically to §5.4 (steps 6–7), redirecting to the admin login screen on `401`.

### 5.6 Independent sessions, one identity provider

**Reversed 2026-10-03** (previously: "single identity, two surfaces" — both apps shared one session, so logging in or out on either surface affected the other). Both apps still authenticate against the same `users` table via one Laravel backend — there is still one identity provider, not two — but each app now gets its **own, fully independent session**: logging in or out on the public frontend has no effect on the admin panel's session, and vice versa, even when both are used in the same browser.

Mechanism: both apps run from the same cookie-scoping domain (`localhost` in dev — ports aren't part of cookie scoping; distinct subdomains in production, e.g. `jogaar.com`/`admin.jogaar.com`, which browsers *would* separate automatically, but the explicit origin-based scoping below makes this robust in both topologies rather than depending on which one happens to be deployed). `App\Http\Middleware\ScopeSessionCookieToOrigin` (prepended to both the `web` and `api` middleware groups, so it runs before Sanctum's stateful wrapper/`StartSession` resolve anything) inspects the request's `Origin`/`Referer` header and gives admin-origin requests a distinct session cookie *name* (`<default>-session` → `<default>-session-admin`). `App\Http\Middleware\VerifyCsrfToken` (a `PreventRequestForgery` subclass, wired in via both `bootstrap/app.php`'s `replaceInGroup('web', ...)` for directly-`web`-tagged routes like `/sanctum/csrf-cookie`, and `config/sanctum.php`'s `middleware.validate_csrf_token` key for Sanctum's own internally-hardcoded stateful pipeline — both paths needed replacing, not just one) does the same for the CSRF cookie (`XSRF-TOKEN` → `XSRF-TOKEN-ADMIN`). The admin panel's `apiRequest()` client reads/sends `XSRF-TOKEN-ADMIN`; the public frontend's `useApi()` is unchanged (`XSRF-TOKEN`, the default). The `role` check gating `/api/v1/admin/*` is unchanged and remains the real authorization boundary — this only fixes *session* independence, not authorization.

### 5.7 What this rules out

- No bearer/API tokens issued to browser clients, ever.
- No token storage in `localStorage`/`sessionStorage` (XSS-exfiltration risk this design avoids by construction).
- No wildcard CORS origins.
- No cross-site (`SameSite=None`) cookies — the domain topology in §5.1 is what makes `Lax` sufficient.

## 6. Directory Structure

### Backend (`backend/`)

```
app/
  Http/
    Controllers/Api/V1/          # public API controllers, incl. ProblemController, MyProblemController,
                                  # ProblemValidationController
    Controllers/Api/V1/Admin/    # admin API controllers, incl. Problem{,Evidence,Report,Ai}Controller
    Requests/                    # Form Requests per module, incl. Requests/Problem/ — IndexProblemRequest
                                  # (Phase 4E) validates public discovery query params
    Resources/                   # API Resources per module — Problem gets three: ProblemResource
                                  # (public), OwnProblemResource (my/problems), AdminProblemResource
    Middleware/                  # incl. EnsureUserIsAdmin
  Models/                        # incl. Problem, ProblemEvidence, ProblemReport, ProblemValidation,
                                  # AiProvider, AiJob, AiLog, AnalyticsEvent (EVENT_NAMES constants)
  Services/                      # one service per module: ProblemService, ProblemEvidenceService,
                                  # ProblemReportService, ProblemValidationService, AiProcessingService,
                                  # NotificationService (list/unread-count/mark-read, always scoped
                                  # through $user->notifications()), AnalyticsService (record() + the
                                  # admin dashboard's countsByEvent()/activeUserCount()/summary() —
                                  # see docs/ANALYTICS_DESIGN.md), SocialCardService (pure PHP GD,
                                  # five *CardPath() renderers — see docs/SOCIAL_CARDS_DESIGN.md),
                                  # incl. SearchService (future)
  Services/Ai/                   # AiProviderInterface (one method: structureProblem — grows with each
                                  # new AI use case, see PROBLEM_DOMAIN_DESIGN.md), AiResult, StubAiProvider
  Policies/
  Jobs/                          # queued jobs — ProcessProblemWithAi (Phase 4B)
  Notifications/                 # ProblemStatusChanged, SolutionStatusChanged (database channel only,
                                  # not queued — see docs/NOTIFICATIONS_DESIGN.md), fired directly from
                                  # ProblemService/SolutionService — no Events/Listeners introduced for this
  Events/ Listeners/             # still unused — only where genuinely decoupled (e.g. a future ProblemPublished)
database/
  migrations/
  seeders/                       # incl. AiProviderSeeder (one seeded `stub` row)
  factories/
routes/
  api.php                        # includes v1.php
  api_v1.php                     # incl. /problems, /my/problems*
  api_v1_admin.php               # incl. /admin/problems*, /admin/problem-reports*
config/
  ai.php                         # driver => AiProviderInterface implementation map — see §9 note
  cors.php                       # explicit origins, supports_credentials=true
  sanctum.php                    # stateful domains
tests/
  Feature/                       # incl. Feature/Problem/, Feature/Admin/ProblemAdminTest.php, Feature/Ai/
  Unit/
```

### Public frontend (`frontend/`)

```
app/
  pages/                 # file-based routing, English slugs, no locale prefix — THIN, delegate to modules/
  components/
    common/               # shared across modules (nav, layout pieces)
    ui/                   # generic presentational pieces — Pagination.vue (Phase 4E, mirrors the
                          # admin app's own component), no UI kit installed, see §7.7
  composables/
    useApi.js             # the universal API request function — see §7.5
  stores/
    common.js             # shared/lookup state: categories, industries, locations — see §7.3
  modules/
    auth/
      stores/auth.js       # the current user — single source of truth, see §7.2. Calls useApi() directly; no separate authService.js (§7.8)
    profile/
      components/          # ProfileCard.vue, ChangePasswordCard.vue — the actual UI
      stores/profile.js     # owns updateProfile()/changePassword() + their loading/error state
    problems/               # implemented — Phase 4B–4F
      components/           # ProblemCard.vue, EvidenceList.vue, SubmitProblemForm.vue, ValidationButtons.vue, BuilderCommitment.vue
      stores/problems.js     # public list/detail/submit/report/validate/commitToBuild + own-data (my/problems) actions
    solutions/              # implemented — Phase 5.3; browse/search page added in the Solution Global Browse & Search phase
      components/           # SolutionCard.vue (Problem-detail summary card + /solutions browse grid), SolutionsSection.vue (Problem-detail "Solutions" list + "I have a solution" creation form)
      stores/solutions.js    # public detail (fetchSolution) + full /solutions browse/search list (fetchSolutions) + homepage "recent" list (fetchRecentSolutions) + create + own-data (my/solutions) actions — the Problem-detail list itself is NOT fetched by this store, it rides along on problem.solutions (attached server-side, see docs/SOLUTION_DOMAIN_DESIGN.md §15/§33)
    notifications/          # implemented — Notifications Foundation + First Trigger phase
      stores/notifications.js # /my/notifications* list/unread-count/mark-read/mark-all-read — also read directly by layouts/default.vue for the header's unread badge (same Pinia singleton, no extra fetch)
    <feature>/              # one module per remaining business feature as it's built
      components/
      stores/               # if the module has any API-backed or cross-component state — see §7.2
  layouts/
  middleware/
  plugins/
  locales/               # bn.json, en.json (UI strings only) — incl. "problems", "solutions" and "notifications" namespaces
  assets/css/main.css    # `@import "tailwindcss";` + the few global rules that aren't utilities
nuxt.config.js
```

Categories/Industries/Locations still have no module folder of their own — they're read through `stores/common.js` directly (`fetchCategories()`/`fetchIndustries()`/`fetchLocations()`), now actually consumed by the Problems module (`pages/problems/index.vue`'s filters) exactly as predicted. See FRONTEND_ROUTES.md §4. Pages: `pages/problems/{index,submit,[slug]}.vue`, `pages/account/problems/{index,[id]}.vue`, `pages/solutions/{index,[slug]}.vue`, `pages/account/solutions/{index,[id]}.vue`, `pages/account/notifications/index.vue`.

`stores/` and `modules/*/stores` are both auto-imported (`imports.dirs` in `nuxt.config.js`), same as `composables/` — a module's store needs no manual import, consistent with `useApi()`.

### Admin panel (`admin/`)

```
src/
  components/
    common/                # AppNav.vue, shared layout pieces
    ui/                    # StatusBadge.vue, Pagination.vue — see §7.7 and ADMIN_MODULES.md §4
  api/
    client.js              # the universal API request function — see §7.5
  stores/
    common.js               # shared/lookup state: categories, industries, locations — see §7.3
  modules/
    auth/
      stores/auth.js          # calls apiRequest() directly; no separate authService.js (§7.8)
    users/
      stores/users.js          # list/detail/status/role state + actions
      views/                    # UsersList.vue, UserDetail.vue — read the store, call its actions
    categories/
      stores/categories.js     # list/detail/save/status state + actions, incl. root-category lookup for the parent picker
      views/                    # CategoriesList.vue, CategoryForm.vue (create + edit)
    industries/
      stores/industries.js
      views/                    # IndustriesList.vue, IndustryForm.vue
    locations/
      stores/locations.js       # incl. fetchParentOptions(type) for the type-dependent parent picker
      views/                    # LocationsList.vue, LocationForm.vue
    problems/                 # implemented — Phase 4B
      stores/problems.js        # list/detail/moderation state + evidence + AI-suggestion actions
      views/                    # ProblemsList.vue, ProblemDetail.vue (thin orchestrator)
      components/               # ProblemRawSubmission/AiSuggestions/StructuredData/EvidenceList/
                                 # ReportsList/Builders/ModerationPanel.vue — see ADMIN_MODULES.md §3
    reports/                  # implemented — Phase 4B (the cross-problem /problem-reports queue)
      stores/reports.js
      views/ReportsList.vue
    <feature>/                # one module per remaining business feature as it's built
      views/
      components/
      stores/                 # if the module has any API-backed or cross-component state — see §7.2
  router/
  locales/                # reserved for future bn admin localization (not wired up — see LOCALIZATION.md §2)
  assets/css/main.css     # `@import "tailwindcss";` + the few global rules that aren't utilities
  App.vue                 # shell only: header, AppNav, <RouterView/>, resolves the current user once
vite.config.js
```

Users/Categories/Industries/Locations/Reports have no `components/` folder — their views stay simple enough to be self-contained. `problems/` is the first module whose own complexity genuinely calls for one (ADMIN_MODULES.md §3) — added when needed, not preemptively, matching how `components/ui/`'s two shared pieces were extracted only once a second module needed them (§7.7).

## 7. Frontend Conventions

Applies to both `frontend/` (Nuxt) and `admin/` (Vue/Vite) unless a difference is called out.

### 7.0 Request/state flow (Phase 4A.1 refactor)

```
Component/Page
    ↓  calls a store action, reads store state
Pinia Store (module store, or stores/common.js)
    ↓  calls request()/apiRequest() with { url, method, params, data, ... }
Universal API Request Function  (inside useApi.js / api/client.js)
    ↓  builds the query string, converts FormData, attaches CSRF/cookies
Existing API Client mechanics (same file — CSRF cookie, credentials, SSR cookie-forwarding)
    ↓
Laravel API
```

A component/page never imports `useApi`/`apiRequest` directly, never builds a query string or `FormData` itself, never parses a raw fetch error, and never shows a confirmation dialog itself. It calls a store action and renders `store.list`/`store.loading.x`/`store.errors.x`. This replaced an earlier `Component → Module Service → API Client` layering (Core Reference Data step) that worked but produced one small service file per module doing little beyond forwarding calls — see §7.8 for when a service file is still the right call.

### 7.1 Module ownership

Business-specific components, stores, and views live inside `modules/<feature>/`, not in the global `components/`/`stores/` folders — those are reserved for things multiple modules actually share (see §7.3). A route/page file (`pages/profile.vue`, a `views/*.vue` routed by `router/index.js`) stays thin: local UI state (form field values, which tab is open, ...) plus calls into the module's store — see the example in §7.2.

A new business module (e.g. `modules/problems/`) gets its own `components/` (or `views/`) and, if it has any API-backed or cross-component state, a `stores/<module>.js`. It does **not** get a `services/*.js` file for ordinary CRUD — that's the store's job now (§7.2). Don't create a `stores/` folder for a module with only local UI state and no API calls of its own.

### 7.2 Pinia — the module state + API layer

Pinia is the standard state store for both apps (`pinia` + `@pinia/nuxt` in `frontend/`; `pinia` wired via `createPinia()` in `admin/src/main.js`), and — as of this refactor — the layer that owns API calls for its module, not just shared state.

**A module store (e.g. `modules/users/stores/users.js`) owns:**
- calling the universal API function for every endpoint that module needs
- `loading` (per action, e.g. `loading.list`/`loading.detail`/`loading.save`/`loading.status`)
- `errors` (per action — either a plain message for list/detail fetches, or a field-keyed object for a 422-validated save; see §7.5)
- the fetched data itself (`list`, `meta`, `current`, and any lookup data specific to that module, e.g. `locations.js`'s `parentOptions`)
- confirmation for its own destructive-ish actions (`confirm: true` passed to the API call — see §7.5)

**A component/page owns:**
- local UI state that only it ever reads: form field values (`reactive({ name, email })`), filter/search-box inputs, which step of a multi-step form is showing
- calling store actions and rendering store state — the shape the task asked for:
  ```js
  const store = useUsersStore()
  const filters = reactive({ search: '', page: 1 })
  function load() { store.fetchUsers(filters) }
  ```
  Filter *values* stay local (only the one list view reads them); the *fetch* — URL, params, loading, errors — is the store's.

**What still never goes in Pinia:** state that's genuinely local to one component and read by nothing else — matching the reasoning the User System step already established, just now applied to the API-call state too, not only form fields.

**Auth store shape** (`modules/auth/stores/auth.js`, same shape in both apps): `state: { user, loaded, loading, errors }`, `getters: { isAuthenticated, isAdmin }`, `actions: { fetchUser, login, logout }`, each action calling the universal API function directly — auth has no business logic beyond "call the endpoint, store the result," so a separate `authService.js` was removed (§7.8, case A). Every screen that needs "who is logged in" reads `useAuthStore().user` — nothing re-fetches or re-holds its own copy. Session state itself is still the Sanctum cookie (§5) — this store is a client-side cache of "what the API told us last," not a second source of truth.

### 7.3 Common store (shared reference data — and only that)

`stores/common.js`, one per app, is where reference/lookup data used by *multiple* modules belongs — `categories`, `industries`, `locations` state and `fetchCategories()`/`fetchIndustries()`/`fetchLocations({ type, parentId })` actions, unchanged in behavior by this refactor (still simple in-memory reuse: a no-op if already loaded, unless `{ force: true }`; `locations` merges filtered fetches into one flat array by id).

**This store does not, and must not, hold:** any module's CRUD list/detail/save state (that's the module's own store, §7.2), problem-specific state, or any business logic. The temptation after this refactor is to reach for `common.js` because it's already there and already has the fetch pattern — resist it. If a fetch is only ever needed by one module, it belongs in that module's store, not here, even if it would be easy to bolt on.

The admin panel's own category/industry/location *management* screens (full CRUD, including inactive records) do **not** go through this store — they use their own module store (`modules/categories/stores/categories.js`, etc.) against the admin API. `stores/common.js` only ever holds the public, active-only view of this data, in both apps.

### 7.4 Tailwind CSS

Both apps use **Tailwind CSS v4** via `@tailwindcss/vite` (not the `@nuxtjs/tailwindcss` community module — as of this writing it still pins Tailwind v3, which would leave the two apps on different major versions of the same tool for no reason). Each app has one `assets/css/main.css` containing `@import "tailwindcss";` plus the small number of global, non-utility rules (currently just a `color-scheme` declaration). Styling is written as Tailwind utility classes directly in template markup; component `<style>` blocks are for the rare case a utility genuinely can't express something, not a parallel styling system.

### 7.5 Universal API request function

One function per app — `useApi().request(...)` (`frontend/app/composables/useApi.js`) and `apiRequest(...)` (`admin/src/api/client.js`) — and the **only** place in either app that calls `fetch`/`$fetch`. Both implement the same Sanctum cookie/CSRF contract as before (§5.4/§5.5: CSRF cookie fetch, `X-XSRF-TOKEN` header, `credentials: include`, Nuxt's SSR cookie-forwarding) — this refactor extended what the function *accepts and returns*, not the auth mechanics underneath it.

**Call shape**, identical in spirit on both apps:
```js
const result = await request({    // or apiRequest({ ... }) in admin
  url: '/admin/categories',       // relative to the API base
  method: 'PUT',                  // GET (default) | POST | PUT | PATCH | DELETE
  params: { search, status, page }, // query string — built centrally, never string-concatenated by a caller
  data: { name, name_bn },        // request body
  formData: false,                // true converts `data` to FormData (scalars, File/Blob, simple arrays — no nested objects; extend only when a real case needs it)
  confirm: true,                  // opt-in only — never automatic for PUT/DELETE
  confirmMessage: 'Deactivate this category?',
  successMessage: '',             // optional override for result.message on success
})
```

**Return shape — never throws**, always resolves to:
```js
{ success, message, data, errors, meta, status, cancelled }
```
`success`/`message`/`data`/`meta` are the backend's own envelope (API_DOCUMENTATION.md §1), passed through as-is — this refactor did not touch the Laravel response format. `errors` is the field-keyed 422 object when present, `{}` otherwise, so a form can do `result.errors.name?.[0]` without checking status codes first. `status` carries the HTTP status (`0` for a network failure) for the rare case a caller needs it. `cancelled` is `true` only when `confirm: true` was set and the user declined — the request is never sent in that case.

**Confirmation** is a native `window.confirm(confirmMessage)` — SweetAlert2 is **not installed** in either app (checked before writing this); this refactor did not add it, per the standing "no new packages without approval" rule. See §7.6 for the trade-off and how to upgrade this later. Confirmation is wired up today on the status-toggle action in Users/Categories/Industries/Locations (the closest existing analog to the task's own "archive a problem" example) — role changes and ordinary saves are not gated, matching their pre-refactor behavior.

**FormData** is built centrally inside the universal function from a plain object (`formData: true`) — no component or store constructs a `FormData` instance itself. Nothing in the app uploads a file yet, so only scalars/File/Blob/simple-array values are handled; this is deliberately not a generic serializer (no nested-object support) until a real case needs one.

**Error handling** is centralized here, not per-caller: a 401/403/404/500/network failure all resolve to `{ success: false, message, errors: {}, status }` uniformly; a 422 additionally populates `errors`. A store never parses a raw Axios/fetch error — it reads `result.success`/`result.errors`/`result.message`.

### 7.6 SweetAlert / confirmation dialog — open decision

Neither app has SweetAlert/SweetAlert2 installed. Per instruction, this refactor did **not** install it — `window.confirm()` is the zero-dependency stand-in wired into the universal API function today (§7.5). This is a real UX trade-off worth revisiting: a native browser confirm is functional but not visually consistent with the rest of the (Tailwind-styled) UI. If/when approved, SweetAlert2 (or an equally small alternative) would slot into exactly one place — the `confirm`/`window.confirm` branch inside `useApi.js`/`api/client.js` — with no change needed to any store or component, since they only ever set `confirm: true` and a message, never call the dialog themselves.

### 7.7 UI kit

No UI kit is installed in either app, reconfirmed at the Core Reference Data step (four admin CRUD modules share the same table/filter/form patterns) and unchanged by this refactor. Genuinely repeated pieces (a status pill, prev/next pagination) are extracted into `components/ui/` instead — see ADMIN_MODULES.md §4 — which is the project's actual answer to "these screens all look similar": shared plain components, not a component library. Revisit only if a screen's complexity genuinely outgrows plain markup, and prefer a small, plain-JS, Vue-3-native library over a large framework if that day comes.

### 7.8 Custom CSS/JS, and when a separate service file is still justified

Prefer Tailwind utilities over custom CSS; keep components focused on markup + wiring.

For API-backed logic, the default is now **Component → Pinia store → universal API function** (§7.0) — no `services/*.js` layer in between for ordinary CRUD. A separate service/utility file is still the right call when it holds **B: meaningful, reusable domain logic that isn't just "call this endpoint"** — e.g. a non-trivial client-side computation, formatting shared across unrelated stores, or a genuinely complex request-shaping step. None of the modules refactored here needed one (`authService.js`, `profileService.js`, `userService.js`, and the category/industry/location services were all **A: pure API wrappers with no logic beyond forwarding to the client** — removed, folded directly into their store). If a future module's service file would contain only endpoint-shaped functions with no logic of its own, that's a sign it belongs in the store instead, not a separate file.

## 8. Design Principles

- Boring, readable code over clever code.
- No abstraction without a real, current requirement.
- Consistent REST conventions and consistent JSON envelope (see API_DOCUMENTATION.md).
- AI output is always a *suggestion*, never auto-published truth — every AI-derived field is editable and traceable to an `ai_jobs` / `ai_logs` record, and requires explicit admin approval before it becomes verified data (see AI_ARCHITECTURE.md).
- Bilingual (bn default, en secondary) at both the UI-string layer and the DB-content layer — kept as two separate concerns, resolved without duplicating URLs (see LOCALIZATION.md).
- Public and admin API surfaces are logically separated (`/api/v1/*` vs `/api/v1/admin/*`) but share the same underlying Services and Models, and the same authentication mechanism.

## 9. Modules (backend)

Authentication ✅, Users ✅, Categories ✅, Industries ✅, Locations ✅, **Problems ✅ (Phase 4B — core: submission, lifecycle, evidence, reports)**, **AI Processing ✅ (Phase 4B — structuring only, via `StubAiProvider`)**, **Problem Validation ✅ (Phase 4C — have_problem/need_solution/willing_to_pay signals)**, **Problem Discovery/Search ✅ (Phase 4E)**, **Builder Commitment ✅ (Phase 4F — `problem_builders`, public + admin visibility, no profile/directory)**, Problem Votes, **Problem Comments ✅ (Phase 5.20 — `problem_comments`, one level of replies, public identity, public + admin visibility, see `docs/COMMENT_DOMAIN_DESIGN.md`)**, Tags, **Solutions ✅ (Phase 5.1–5.3 — schema, backend CRUD/workflow API, and public Nuxt UX; Solution Global Browse & Search phase added `/solutions` search/filter/sort; admin UI/AI/collaboration not implemented, see `docs/SOLUTION_DOMAIN_DESIGN.md`)**, AI Providers (management UI), Search, **Notifications ✅ (Notifications Foundation + First Trigger phase — Laravel's standard database notifications; Problem/Solution status-change triggers only; email/push/preferences/other triggers not implemented, see `docs/NOTIFICATIONS_DESIGN.md`)**, **Analytics ✅ (Analytics Foundation & Product Analytics phase — `analytics_events` table, 20 approved lifecycle/discovery events, admin-only `/analytics` dashboard with 7/30/90-day ranges; no `analytics_daily_stats`, no score/ranking/trending, see `docs/ANALYTICS_DESIGN.md`)**, **CMS ✅ (Phase 5.17 — pages + FAQ, public + admin)**, **Can You Solve This? ✅ (a curated engagement feature — `problem_challenges` table, one admin-picked published Problem shown publicly with real metrics, reuses the existing builder-commitment flow; no score/ranking/leaderboard/AI recommendation, see `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`)**, **Shareable Social Cards ✅ (branded 1200×630 PNG cards for Problem/Can You Solve This/Weekly Challenge/Problem Pulse/Solution, pure PHP GD — no new package, no external image service; full OG/Twitter Card metadata + `ShareButtons.vue` on all five; no new table, cards cached on the existing `public` disk, see `docs/SOCIAL_CARDS_DESIGN.md`)**, Settings, Admin Management.

✅ = implemented. Everything else remains a planned module per the phase list this document was built against.

Each module follows the same file layout: Migration(s) → Model → Form Requests → Service → Policy (where authorization is non-trivial) → Controller → Resource → Routes.

## 10. Environments

`local`, `staging`, `production`. Each app (backend, frontend, admin) has its own `.env` (with `.env.example` committed). See DEPLOYMENT.md for full details, including the subdomain topology this auth design depends on.

## 11. Related Documents

- [DATABASE_DESIGN.md](./DATABASE_DESIGN.md)
- [API_DOCUMENTATION.md](./API_DOCUMENTATION.md)
- [FRONTEND_ROUTES.md](./FRONTEND_ROUTES.md)
- [ADMIN_MODULES.md](./ADMIN_MODULES.md)
- [AI_ARCHITECTURE.md](./AI_ARCHITECTURE.md)
- [LOCALIZATION.md](./LOCALIZATION.md)
- [DEPLOYMENT.md](./DEPLOYMENT.md)
