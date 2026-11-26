# Jogaar Bangladesh — API Documentation

Base URL: `/api/v1/`. Admin routes live under `/api/v1/admin/` and share the same versioning, but require `role` in (`admin`,`super_admin`) via middleware + policies.

## 1. Response Envelope

Success:
```json
{
  "success": true,
  "message": "...",
  "data": {}
}
```

Error:
```json
{
  "success": false,
  "message": "...",
  "errors": {}
}
```

Paginated list responses nest pagination meta alongside `data`:
```json
{
  "success": true,
  "message": "OK",
  "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 20, "total": 134, "last_page": 7 }
}
```

No stack traces or internal exception details in production responses; exceptions are logged server-side (see DEPLOYMENT.md).

## 2. Authentication

Laravel Sanctum, **SPA cookie-based session auth** — no bearer tokens are issued to browser clients. The full flow (CSRF cookie, session cookie, subdomain topology, SSR cookie-forwarding for Nuxt) is specified in [PROJECT_ARCHITECTURE.md §5](./PROJECT_ARCHITECTURE.md#5-authentication-architecture); this section only lists the endpoints.

Every request in this table (except `GET /sanctum/csrf-cookie` and `GET /auth/me`) requires the caller to have first fetched `GET /sanctum/csrf-cookie` and to send the resulting `X-XSRF-TOKEN` header, with `credentials: 'include'` on every call.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/sanctum/csrf-cookie` | must be called once before login/register/logout; sets `XSRF-TOKEN` + session cookie |
| POST | `/api/v1/auth/register` | name, email, password, password_confirmation → establishes session (the new user is logged in immediately); `throttle:6,1` — `429` after 6 attempts/minute/IP (§11) |
| POST | `/api/v1/auth/login` | establishes session (no token in the response body); rejects an `inactive` user's credentials same as a wrong password; `throttle:6,1` — `429` after 6 attempts/minute/IP (§11) |
| POST | `/api/v1/auth/google` | `{credential}`, the ID token from Google's "Sign in with Google" button. Verified with Google (`tokeninfo`): audience = the admin-set `google_client_id`, a Google issuer, not expired, verified email. Matches the account by Google `sub`, then by email (linking an existing email/password account), else creates one (random password; the user can set one via forgot-password). Then establishes a session exactly like `/auth/login`. `201` + `meta.created: true` for a new account, `200` otherwise. `422` on `credential` when Google sign-in isn't configured, the token is invalid, the account is inactive, or the email is already linked to a different Google account. `throttle:6,1` |
| POST | `/api/v1/auth/logout` | auth required, invalidates session server-side |
| GET | `/api/v1/auth/me` | current user from session; `401` if unauthenticated/expired |
| POST | `/api/v1/auth/forgot-password` | **implemented** (Phase 5.14). Body: `email` (well-formed email only — deliberately no `exists:users,email` rule, which would leak enumeration through a 422). Always returns the exact same `200` response — `{"success":true,"message":"If an account exists for that email, a password reset link has been sent.","data":null}` — whether or not the email has an account; uses Laravel's own `Password::sendResetLink()` (built-in token generation/hashing/expiry, `config/auth.php`'s `passwords.users` broker, `password_reset_tokens` table). `throttle:6,1` — `429` after 6 attempts/minute/IP (§11), same as login/register. The emailed reset link points at the Nuxt frontend (`FRONTEND_URL` env var, reused from `config/cors.php` — not a new env var), not the Laravel backend: `{FRONTEND_URL}/reset-password?token=...&email=...`, via `ResetPassword::createUrlUsing()` registered in `AppServiceProvider::boot()`. Uses Laravel's default `ResetPassword` notification content — only the URL is customized, not the email template. The email is sent via `defer()`, i.e. after the response has gone out, so an existing account's SMTP round-trip can't be told apart by response time, and an SMTP failure is logged (Laravel `rescue()`s deferred callbacks) instead of returning a `500`. Delivery uses whatever `MAIL_MAILER` is configured — `log` writes the link to `storage/logs/laravel.log`; `smtp` sends real mail (see `docs/DEPLOYMENT.md` §5). |
| POST | `/api/v1/auth/reset-password` | **implemented** (Phase 5.14). Body: `token`, `email`, `password` (+`password_confirmation`, `Password::defaults()` — same rule as registration). Uses Laravel's own `Password::reset()` — an invalid, tampered, reused, or expired token all return the same clean `422` (`{"token": ["This password reset link is invalid or has expired."]}`), never a raw framework exception. Does **not** start a session on success (no `Auth::login()`) — the client must log in separately afterward. `throttle:6,1` — `429` after 6 attempts/minute/IP (§11). |

There is no email verification — removed from scope (Phase 5.34). Registration logs the user in immediately; no endpoint, middleware or `email_verified_at` column exists.

Admin login reuses the same endpoints and the same session; `role` gates access to `/api/v1/admin/*` via `EnsureUserIsAdmin` middleware (`403` for an authenticated non-admin, `401` for unauthenticated).

**Phone + OTP sign-in (2026-10-27)** — every endpoint answers `404 "Phone sign-in is not enabled."` until an SMS provider is configured on the server (`SMS_DRIVER` + credentials, see docs/DEPLOYMENT.md); public `GET /site-settings` carries the derived flag `phone_login_enabled` and the frontend shows nothing about phone sign-in while it is `false`. Numbers are accepted in any common Bangladeshi form (`01712345678`, `+880 1712-345678`, …) and normalised to E.164; only 013–019 mobile prefixes are valid.

| Method | Endpoint | Notes |
|---|---|---|
| POST | `/api/v1/auth/phone/code` | `{phone}` → SMS a 6-digit code (valid 5 min). `{phone, expires_in, resend_after}`. `422 phone` for an invalid number, a resend within 60 s, more than 5 codes per number per hour, or a provider failure (the code is then discarded). `throttle:6,1` |
| POST | `/api/v1/auth/phone/verify` | `{phone, code, name?}` → logs into the account whose **verified** phone this is, or creates one (`email` null, phone verified). A new number without `name` → `422 name`, code left usable. Wrong code → `422 code` with attempts left; 5 wrong guesses or expiry kill the code. Session like `/auth/login`; `201` + `meta.created: true` for a new account. `throttle:10,1` |
| POST | `/api/v1/user/phone/code` | auth — same as above, for adding a phone to the logged-in account |
| POST | `/api/v1/user/phone/verify` | auth — `{phone, code}` → sets the account's phone + `phone_verified_at`. `422 phone` if another account already has this verified number |
| PUT | `/api/v1/user/notification-preferences` | auth — `{email_notifications: bool}`; JSON (the profile form is multipart) |
| GET | `/api/v1/email/unsubscribe/{user}` | **signed URL** from the footer of every notification e-mail; no login. Turns `email_notifications` off and redirects to `{FRONTEND_URL}/email-unsubscribed`. `403` without a valid signature |

`UserResource` gained `phone_verified` (bool) and `email_notifications` (bool); `email` may be `null`. `PUT /user/profile`: `email` is optional only for an account with a verified phone, and a verified phone can't be changed there (`422 phone`) — only through `/user/phone/*`.

## 3. User Profile (Public)

All three endpoints require `auth:sanctum` (`401` if unauthenticated) and only ever act on the caller's own account — there is no `{id}` parameter.

| Method | Endpoint | Request fields | Notes |
|---|---|---|---|
| GET | `/api/v1/user/profile` | — | returns the caller via `UserResource` |
| PUT | `/api/v1/user/profile` | `name`, `email` | `email` must be unique (ignoring the caller's own row); `role`/`status`/`password` are not accepted here — sending them in the body is silently ignored, not an error |
| PUT | `/api/v1/user/password` | `current_password`, `password`, `password_confirmation` | `current_password` is verified against the stored hash (Laravel's built-in `current_password` rule); `password` must satisfy `Password::defaults()` and be confirmed |

**Response (`GET`/`PUT /user/profile`):**
```json
{
  "success": true,
  "message": "OK",
  "data": { "id": 1, "name": "...", "email": "...", "role": "user", "created_at": "..." }
}
```

**Response (`PUT /user/password`):** `data` is `null` — no password data is ever returned.

**Validation errors (422):** `name` (required, string, max:255), `email` (required, email, unique), `current_password` (required, must match), `password` (required, confirmed, meets password policy) — each keyed under `errors` per field, per the standard error envelope.

**Session behavior after a password change:** the current device's session id is regenerated (fixation defense). Sanctum's `AuthenticateSession` middleware (already active — see PROJECT_ARCHITECTURE.md §5) transparently logs out any *other* device's session the next time it's used, since it re-validates a stored password hash on every request. No token store, no explicit "log out other devices" endpoint needed under this cookie-based architecture.

## 4. Problems (Public + own) — implemented (Phase 4B — Problem Core)

Full design rationale in `docs/PROBLEM_DOMAIN_DESIGN.md` (see its "Phase 4B implementation notes" section for exactly where this differs from the original design). Tags and related-problem endpoints are **not implemented** — deferred to later phases per that document. `problem_validations` (have_problem/need_solution/willing_to_pay) is **implemented** — see `docs/PROBLEM_VALIDATION_DESIGN.md`. `problem_builders` ("I'm building this" commitments) is **fully implemented** (Phase 4F.1–4F.4, public + admin visibility) — see `docs/BUILDER_DOMAIN_DESIGN.md`; there is still no Builder profile, Solution entity, `role=builder`, builder directory, or any admin action beyond read-only visibility. `problem_comments` is **implemented** (Phase 5.20) — see `docs/COMMENT_DOMAIN_DESIGN.md`.

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/problems` | optional | published only; filters: `search`, `category_id`, `industry_id`, `location_id`, `is_featured` (boolean — Phase 5.18), `sort` (`published_at`\|`created_at`), `direction`, `per_page` — see `docs/PROBLEM_DISCOVERY_DESIGN.md` (Phase 4E) for full behavior: `search` is bilingual (`title`/`description`/`title_bn`/`description_bn`) and matches AND-of-words, not a whole-phrase substring; `category_id` also matches a root category's direct subcategories; `location_id` also matches every descendant under a selected division/district (bounded, non-recursive); `is_featured` is a plain filter, not a ranking boost — the default list order is unaffected; an invalid `category_id`/`industry_id`/`location_id`/`sort` returns `422`, not silently-ignored |
| GET | `/api/v1/problems/{slug}` | optional | published only, `404` otherwise; includes visible evidence, `validation_summary`, `is_own_problem`, `builder_count`, `builders` (`[{id, name}]` — minimal, public, no `note`/timestamps), (if authenticated) `my_signals`/`am_building`, and (Phase 5.3) `solution_count` (true total published) + `solutions` (latest 5 published only, `[{id, title, title_bn, slug, website_url, demo_url, published_at, user:{id,name}}]` — no `description`, no `status`; see `docs/SOLUTION_DOMAIN_DESIGN.md` §15) |
| POST | `/api/v1/problems` | required | **one-step submission** — body: `{title (5–255), raw_submission (10–10000), category_id?, industry_id?, location_id?, suggested_category?, suggested_location?}` (`suggested_*` = the submit form's "Others" free text, 2–100 chars, whitespace-collapsed; `422` if sent together with the matching `*_id`; exposed on `OwnProblemResource`/`AdminProblemResource` only, never public) → creates the problem directly in `pending_review` (no draft step), with `description` seeded from `raw_submission` and a slug from `title`; notifies the owner (`problem_status_changed`) and records both `problem_created` and `problem_submitted_for_review` analytics events |
| POST | `/api/v1/problems/{id}/report` | required | body: `{reason, note?}`; problem must be `published` (`404` otherwise); one report per (problem, user) — `422` on repeat |
| POST | `/api/v1/problems/{id}/validations` | required | body: `{signal_type, expected_budget?}`; problem must be `published` (`404` otherwise); the problem's own owner is rejected (`403`); one signal per (problem, user, signal_type) — `422` on repeat |
| PUT | `/api/v1/problems/{id}/validations/{signalType}` | required | body: `{expected_budget}`; `signal_type` itself is immutable (change = `DELETE` + `POST`); `422` if `signalType` isn't `willing_to_pay` (only signal type with mutable data); `404` if the caller has no such signal |
| DELETE | `/api/v1/problems/{id}/validations/{signalType}` | required | retracts the caller's own signal; idempotent — a missing signal is `200`, not `404` |
| GET | `/api/v1/problems/{id}/validation-summary` | optional | aggregate counts only: `{have_problem, need_solution, willing_to_pay}` — no individual records, no budget aggregation in this phase (see `docs/PROBLEM_VALIDATION_DESIGN.md` §6) |
| POST | `/api/v1/problems/{id}/builders` | required | body: `{note?}` (max 2000 chars); problem must be `published` (`404` otherwise); **self-building is allowed** (the problem's own owner may commit — deliberately the opposite rule from validations, see `docs/BUILDER_DOMAIN_DESIGN.md` §6); one commitment per (problem, user) — `422` on repeat, not a raw database error |
| DELETE | `/api/v1/problems/{id}/builders` | required | retracts the caller's own commitment; idempotent — a missing commitment is `200`, not `404` |
| GET | `/api/v1/problems/{id}/comments` | optional | **implemented (Phase 5.20)** — see `docs/COMMENT_DOMAIN_DESIGN.md`. Published-only (`404` otherwise). No auth required — identity is public for every viewer (§8), so there's no viewer-specific shape to gate. Visible-only, top-level comments with their visible replies nested one level: `{id, body, user:{id,name}, parent_id, status, replies:[...], created_at, updated_at}` |
| POST | `/api/v1/problems/{id}/comments` | required | body: `{body}` (max 2000 chars) + `{parent_id?}`; **self-commenting is allowed** (§3 — no inflation risk, unlike validations); `parent_id`, if given, must reference an existing, visible, top-level comment on the *same* problem — `422` on a reply-to-a-reply, a cross-problem id, or a hidden parent |
| PUT | `/api/v1/problems/{id}/comments/{commentId}` | required (author) | body: `{body}` only; `403` if the caller isn't the comment's own author |
| DELETE | `/api/v1/problems/{id}/comments/{commentId}` | required (author) | hard delete; `403` if not the author; deleting a top-level comment **cascades the delete to its replies at the DB level** (`parent_id`'s `cascadeOnDelete()`), per the confirmed 2026-10-03 decision — no `deleted_at` anywhere in this table (§9) |

**The caller's own problems, any status** (`/api/v1/my/problems*`, all `auth:sanctum`) — a problem that doesn't exist or isn't the caller's own is always `404`, never `403`:

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/my/problems` | filters: `status`, `per_page` |
| GET | `/api/v1/my/problems/{id}` | includes `raw_submission`, `status`, `rejection_reason` — never `admin_notes` |
| PUT | `/api/v1/my/problems/{id}` | structured fields only (`title`, `title_bn`, `description`, `description_bn`, `category_id`, `industry_id`, `location_id`, `frequency`, `severity`, `current_workaround`, `current_workaround_bn`); only while `draft`/`pending_review`, `422` otherwise |
| DELETE | `/api/v1/my/problems/{id}` | soft delete; only while `draft`, `422` otherwise |
| POST | `/api/v1/my/problems/{id}/submit` | `draft` → `pending_review`; `422` if not currently `draft`. Only needed for problems saved as drafts before one-step submission — new submissions are never `draft` |
| POST | `/api/v1/my/problems/{id}/evidence` | body: `{type, description?, url?, file?}`; `multipart/form-data` when `file` is present |

**Response (`GET`/`POST /problems`, public):** `ProblemResource` — never includes `raw_submission`, `status`, or submitter identity.
**Response (`/my/problems*`):** `OwnProblemResource` — includes `raw_submission`/`status`/`rejection_reason`, never `admin_notes`.

## 5. Taxonomies / Core Reference Data (Public)

Categories, Industries, and Locations are **implemented** (Core Reference Data step). Tags are not.

All list/detail endpoints below are public (no auth), return **active records only**, and use the standard paginated envelope (§1) with `meta` — `per_page` defaults to 50, capped at 200 (a higher default/cap than Users' 20/100, since reference-data lists are typically consumed in bulk for dropdowns/filters, not browsed page by page).

| Method | Endpoint | Query params | Notes |
|---|---|---|---|
| GET | `/api/v1/categories` | `per_page` | flat list, includes each row's `parent` (`whenLoaded`, null for root categories) |
| GET | `/api/v1/categories/{slug}` | — | includes `children` (active only); `404` if the slug doesn't exist or isn't active |
| GET | `/api/v1/industries` | `per_page` | flat list |
| GET | `/api/v1/industries/{slug}` | — | `404` if the slug doesn't exist or isn't active |
| GET | `/api/v1/locations` | `per_page`, `type` (`division`\|`district`\|`upazila`), `parent_id` | **flat and filterable by design** — a client loads one level of the hierarchy at a time (e.g. `?type=district&parent_id=3`) instead of the API returning the whole division→district→upazila tree in one response |
| GET | `/api/v1/locations/{slug}` | — | includes `parent`; `404` if the slug doesn't exist or isn't active |

`GET /api/v1/tags` is not implemented yet.

**Resource shape** (`CategoryResource`/`IndustryResource`/`LocationResource` — one resource class per entity for both public and admin use; nothing in them is sensitive the way a user's password/role is, so no separate `Admin*Resource` was needed, unlike Users):

```json
{
  "id": 1, "name": "E-commerce", "name_bn": "E-commerce", "slug": "e-commerce",
  "description": null, "description_bn": null, "icon": null,
  "parent_id": null, "status": "active", "sort_order": 0,
  "parent": null,
  "children": [{ "id": 2, "name": "Online Shopping", "name_bn": "...", "slug": "e-commerce-online-shopping" }],
  "created_at": "...", "updated_at": "..."
}
```

Locations add `type` and drop `description`/`icon`/`children` (children aren't included — see the flat-listing note above); `parent` includes `type` too.

## 6. Builders & Solutions

**Builders**: per-problem commitment implemented — see §4/§5 above (`POST`/`DELETE /api/v1/problems/{id}/builders`, `builder_count`/`builders` on the Problem resource) and `docs/BUILDER_DOMAIN_DESIGN.md`. A minimal, no-new-table public directory is **implemented** (Phase 5.16 — see `docs/BUILDER_DOMAIN_DESIGN.md`'s "Phase 5.16 status" note):

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/builders` | public | paginated; each row `{id, name, commitment_count}` — only users with ≥1 `problem_builders` row appear at all; `commitment_count` is a plain `COUNT(*)`, never weighted/ranked; optional `?search=` (simple name LIKE); `?per_page=` clamped like `ProblemService`'s own convention |
| GET | `/api/v1/builders/{id}` | public | `{id, name, commitment_count, problems: [{id, title, slug, category, published_at}]}` — `problems` is **published-only**; a commitment on a draft/pending/rejected/archived problem never appears here, same as everywhere else those statuses stay non-public; `404` for a user with zero commitments (not every `User` row is a directory entry) |

Still no `builders` profile table, no `role=builder`, no "become a builder" flow, no verified-builder concept, no ranking/"top builders" framing, and no `PUT`/edit endpoint — a Builder is still just an authenticated `User` who created a `problem_builders` row, and `{id, name}` remains the ceiling of what's ever shown. The original Phase-0 sketch's richer list/profile/edit-profile proposal is **not** what got built; superseded by §4/§5 and this minimal directory, not resurrected.

**Solutions**: backend API implemented (Phase 5.1 foundation + Phase 5.2 CRUD/workflow + Phase 5.6 signals/feedback + Solution Global Browse & Search phase). Full rationale, data model, and every decision's status in `docs/SOLUTION_DOMAIN_DESIGN.md` and `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md`. No collaboration feature exists.

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/solutions` | optional | published only, newest-published-first by default; backs both the homepage's "Recent Solutions" section (no params) and the full `/solutions` browse/search page — **implemented (Solution Global Browse & Search phase)**. `?search=` is bilingual multi-word AND against the Solution's own `title`/`title_bn`/`description`/`description_bn` (never the related Problem's); `?category_id=`/`?industry_id=`/`?location_id=` filter via the related Problem (`whereHas('problem', ...)`) — a Solution has no taxonomy of its own — reusing `IndexProblemRequest`'s identical validation (`category_id`/`location_id` hierarchy-inclusive, `industry_id` exact) and `ProblemService::resolveCategoryIds()`/`resolveLocationIds()`'s identical resolution logic; `?sort=published_at` (the only allowed value) + `?direction=asc\|desc` (default `desc`) — no popularity/traction/score sort exists or is planned; `?per_page=`/`?page=` same clamp convention as every other list. Each item: `{id, title, title_bn, slug, description, description_bn, website_url, demo_url, problem: {id,slug,title}, user: {id,name}, published_at}` — no `status`, no per-item `signal_summary`/`feedback_count`/`feedback` (detail-only, see below) |
| GET | `/api/v1/solutions/{slug}` | optional | published only, `404` otherwise; `{id, title, title_bn, slug, description, description_bn, website_url, demo_url, problem: {id,slug,title}, user: {id,name}, published_at, signal_summary: {interested,would_use,used,would_pay}, feedback_count, feedback: [...]}` and, if authenticated, `my_signals`/`my_feedback` — no `status`, no email/phone, no `deleted_at`. `feedback` is the latest 5 visible-only records; anonymous `{id, feedback_text, created_at}` for everyone except the Solution's own owner, who additionally sees `user: {id, name}` (never email) |
| POST | `/api/v1/problems/{id}/solutions` | required | body: `{title, title_bn, description, description_bn, website_url?, demo_url?}`; Problem must be `published` (`404` otherwise, same not-found-not-forbidden convention as `/problems/{id}/builders`); **no prior builder commitment required** (docs/SOLUTION_DOMAIN_DESIGN.md §6/§8); `user_id`/`status`/`published_at`/`slug` are always server-set, never accepted from the client; slug generated from `title` server-side, suffix-on-collision, immutable once set |
| GET | `/api/v1/my/solutions` | required | the caller's own solutions, any status, paginated; `?status=` filter |
| GET | `/api/v1/my/solutions/{id}` | required | owner only — another user's solution (or a nonexistent one) is `404`, not `403` |
| PUT | `/api/v1/my/solutions/{id}` | required (owner) | only while `draft` or `rejected` (`422` otherwise); `problem_id`/`user_id`/`status`/`published_at`/`deleted_at`/`slug` are never accepted; a title change never regenerates the slug |
| DELETE | `/api/v1/my/solutions/{id}` | required (owner) | only while `draft` (`422` otherwise); soft delete, mirrors `DELETE /my/problems/{id}` |
| POST | `/api/v1/my/solutions/{id}/submit` | required (owner) | `draft`\|`rejected` → `pending_review` only (`422` otherwise); `published_at` stays null |
| GET | `/api/v1/admin/solutions` | admin | every status, paginated; `?status=` filter; `{...} + user:{id,name,email}`, still never `deleted_at` |
| GET | `/api/v1/admin/solutions/{id}` | admin | same shape as list item |
| POST | `/api/v1/admin/solutions/{id}/publish` | admin | `pending_review → published` only (`422` otherwise); sets `published_at` |
| POST | `/api/v1/admin/solutions/{id}/reject` | admin | `pending_review → rejected` only (`422` otherwise); no rejection-reason field exists |
| POST | `/api/v1/admin/solutions/{id}/archive` | admin | `published → archived` only (`422` otherwise); **admin-only**, no owner-facing archive endpoint |
| POST | `/api/v1/solutions/{id}/signals` | required | body: `{signal_type, expected_price?}`; `signal_type` one of `interested`\|`would_use`\|`used`\|`would_pay`; Solution must be `published` (`404` otherwise); Solution's own owner blocked (`403`); duplicate `(solution,user,signal_type)` is a domain-level `422`, not a raw DB error; `expected_price` (whole BDT) only ever persists for `would_pay`, silently ignored otherwise (same convention as `problem_validations.expected_budget`) |
| PUT | `/api/v1/solutions/{id}/signals/{signalType}` | required (signaler) | body: `{expected_price}`; only `would_pay` has updatable data (`422` otherwise); a missing signal is `404` |
| DELETE | `/api/v1/solutions/{id}/signals/{signalType}` | required (signaler) | retracts; idempotent — a missing signal is `200`, not `404` |
| POST | `/api/v1/solutions/{id}/feedback` | required | body: `{feedback_text}` (max 2000 chars); one record per `(solution,user)` — a second call is a domain-level `422`; Solution must be `published` (`404` otherwise); Solution's own owner blocked (`403`) |
| PUT | `/api/v1/solutions/{id}/feedback` | required (author) | body: `{feedback_text}`; edits the caller's own record in place regardless of its current `visible`/`hidden` status; a missing record is `404` |
| DELETE | `/api/v1/solutions/{id}/feedback` | required (author) | deletes the caller's own record; idempotent |
| PUT | `/api/v1/admin/solutions/{id}/feedback/{feedbackId}/status` | admin | body: `{status: visible\|hidden}`; mirrors `PUT /admin/problems/{problemId}/evidence/{evidence}/status` exactly |

Admin's `GET /api/v1/admin/solutions/{id}` additionally returns `signal_summary` (same shape as public), `would_pay_prices` (admin-only — a plain array of raw amounts, e.g. `[500, 1200]`, deliberately never attached to a user identity, per `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §10), `feedback_count` (visible-only), and the full `feedback` list including hidden records with `user: {id, name, email}` attached. No per-user signal identity (who gave which signal) is exposed anywhere, including to admin.

No `PATCH .../status` or any generic status-mutation endpoint exists — every transition is its own named action, a deliberate divergence from `/admin/problems/{id}/status`. No admin content-edit endpoint exists (unlike Problem's `PUT /admin/problems/{id}`) — admin's only actions on a Solution are view/publish/reject/archive.

## 7. Search

**Implemented** (Phase 5.11). LIKE-based (not full-text/`MATCH...AGAINST`) across published Problems and active Categories/Industries/Locations — no `tags` table exists anywhere in this schema, so the "tags" mentioned in this section's earlier wording was never accurate and has been removed; search is scoped to the four entities that actually exist. Abstracted behind `App\Services\Search\SearchServiceInterface`, bound to the sole implementation `App\Services\Search\MysqlSearchService` in `AppServiceProvider::register()`, so a dedicated engine (e.g. Meilisearch) can be swapped in later without any controller or frontend contract change. Solutions are deliberately excluded from search results — see `docs/SOLUTION_DOMAIN_DESIGN.md`.

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/search?q=&per_type=` | none | Public. `q` is optional — an absent/blank/whitespace-only query returns the empty-result shape for every type, not an error and not "show everything" (a deliberate difference from `/problems`' own listing-endpoint default, since this is a dedicated results view, not a browse page). `per_type` defaults to 10, clamps to [1, 50]. |

Search is bilingual and multi-word AND (every whitespace-separated word in `q` must appear in at least one of an entity's searchable columns — Problems: `title`/`description`/`title_bn`/`description_bn`; Categories/Industries/Locations: `name`/`name_bn`), mirroring `ProblemService`'s own search semantics exactly. Only `Problem::published()` and `Category`/`Industry`/`Location::active()` rows are matched.

### Problem Pulse

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/problem-pulse` | none | Public, observational "what's happening right now" snapshot — **not a ranking system**, see `docs/PROBLEM_PULSE_DESIGN.md`. No params. Returns `{summary: {new_problems, new_validations, new_builders, new_solutions}, sections: {new_problems, recently_validated, builders_working, recent_solutions}, period: {label, from, to}}`. Period is a rolling 7-day window (`"This Week"`), the one date-window definition this feature uses. Every section is `ProblemResource`/`SolutionResource` (published-only), capped at 9 items, ordered by recency — never by a score/count. `recently_validated`/`builders_working` items carry an extra `recent_validation_count`/`recent_builder_count` (activity within the period only, not an all-time total). |

### Can You Solve This?

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/can-you-solve-this` | optional | Public, a single curated challenge snapshot — not a list, no pagination. See `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`. `data` is `null` when no challenge is currently active/scheduled, or when the selected Problem is no longer published (re-checked live, not just at admin-curation time) — a normal empty state, not a `404`. Otherwise returns `{title, title_bn, intro, intro_bn, problem}` — `title`/`intro` (and their `_bn` pairs) are already the *resolved* value (the admin's custom override if set, otherwise the Problem's own `title`/`description`), so the frontend needs no fallback logic of its own. `problem` is a full `ProblemResource` with the same detail-only fields `ProblemController::show()` attaches (`validation_summary`, `builder_count`/`builders`/`am_building`, `solution_count`) — `am_building`/the builder-commitment action on this page reuse the existing `POST/DELETE /problems/{id}/builders` endpoints directly, no second builder system. Fires a `can_you_solve_viewed` analytics event (only when a challenge is actually returned). |

### Weekly Challenge

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/weekly-challenge` | optional | Public, a single current-week challenge snapshot — not a list, no pagination. See `docs/WEEKLY_CHALLENGE_DESIGN.md`. A deliberately separate, parallel feature to "Can You Solve This?" above (built concurrently — see that doc's §1), with an enforced weekly cadence instead of an optional schedule: at most one *active* `weekly_challenges` row may ever cover a given day (overlap rejected at write time). `data` is `null` when no challenge is active for today, or when its Problem is no longer published (re-checked live) — a normal empty state, not a `404`. Returns `{id, title, title_bn, description, description_bn, week_start, week_end, status, sort_order, problem, validation_summary, builder_count, solution_count, created_at, updated_at}` — `problem` is a minimal summary (`id, slug, title, title_bn, category, industry, location`) plus `builder_count`/`builders`/`am_building` so the frontend can reuse `BuilderCommitment.vue` directly against it, never a full `ProblemResource`. Fires a `weekly_challenge_viewed` analytics event (only when a challenge is actually returned). |

### Shareable Social Cards

See `docs/SOCIAL_CARDS_DESIGN.md` for the full design (dimensions, data sources, caching strategy). Branded 1200×630 PNG images, pure PHP GD (no new package, no external image service) — English-only card text (Bengali conjunct shaping isn't something GD's text renderer can do correctly; the page's own `og:title`/`og:description` meta stays fully bilingual).

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/social-cards/problem/{slug}` | none | `404` for a draft/pending/rejected/archived Problem or an unknown slug. `?download=1` sends `Content-Disposition: attachment` instead of `inline`. |
| GET | `/api/v1/social-cards/solution/{slug}` | none | Same gating, for a published Solution. |
| GET | `/api/v1/social-cards/can-you-solve-this` | none | `404` when no challenge is currently active (same visibility rule as `GET /can-you-solve-this` above). |
| GET | `/api/v1/social-cards/weekly-challenge` | none | `404` when no challenge is current (same visibility rule as `GET /weekly-challenge` above). |
| GET | `/api/v1/social-cards/problem-pulse` | none | Always available — Problem Pulse has no "empty" state the way a single-item challenge does. |
| POST | `/api/v1/social-cards/track` | optional | `{event: share_clicked\|card_downloaded, card_type, entity_type?, entity_id?, platform?}` — `card_type`/`platform` validated against fixed whitelists (`422` otherwise). Records `social_share_clicked`/`social_card_downloaded`; `user_id` is `null` for a guest. The only two analytics events in this project fired purely from a client-side interaction, not from inside an existing lifecycle Service. |

Every image response: `Content-Type: image/png`, `Cache-Control: public, max-age=3600`. Cached on the existing `public` disk, keyed deterministically by `{type}-{id}-{content_fingerprint}-{hour_bucket}` — regenerates immediately on a real content edit, and at most hourly for live-count staleness. No permanent duplicate file per share/download click.

Response shape — grouped by type, not a single merged/ranked list (there is no relevance scoring):

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "problems": { "total": 3, "items": [ /* ProblemResource shape */ ] },
    "categories": { "total": 1, "items": [ { "id": 7, "name": "...", "name_bn": "...", "slug": "...", "type": "category" } ] },
    "industries": { "total": 0, "items": [] },
    "locations": { "total": 0, "items": [] }
  }
}
```

Each group's `items` is capped at `per_type`; `total` is the true count regardless of the cap, so a caller can show "N more — refine your search."

### 7.1 Sitemap source

`GET /api/v1/sitemap` — public, no parameters. Slug + `updated_at` (ISO 8601) of every publicly reachable record, unpaginated: `{"success":true,"message":"OK","data":{"problems":[{"slug":"...","updated_at":"..."}],"solutions":[...],"categories":[...],"industries":[...],"locations":[...],"cms_pages":[...]}}`. Same visibility as each entity's public detail endpoint (published Problems/Solutions/CMS pages — soft-deleted excluded — and active taxonomies); builder profiles are deliberately absent. Consumed only by the Nuxt `/sitemap.xml` route — see `docs/FRONTEND_ROUTES.md` §5.

### 7.2 Site settings (SEO + tracking IDs)

`GET /api/v1/site-settings` is public and takes no parameters. It returns every allowlisted key, `null` when unset: `{"success":true,"message":"OK","data":{"site_name":null,"site_name_bn":null,"default_meta_description":null,"default_meta_description_bn":null,"default_og_image_url":null,"twitter_handle":null,"social_profile_urls":null,"google_site_verification":null,"bing_site_verification":null,"facebook_domain_verification":null,"gtm_container_id":null,"ga4_measurement_id":null,"meta_pixel_id":null}}`. Nothing here is secret, since every value ends up in the page HTML. The response is cached server-side until the next admin update. It's consumed by the Nuxt `plugins/site-settings.js` once per SSR request. See `docs/SEO_AND_TRACKING_DESIGN.md`.

## 8. Notifications

**Implemented (Notifications Foundation + First Trigger phase)** — see `docs/NOTIFICATIONS_DESIGN.md`. Laravel's standard database-notifications table (via `Notifiable`), one notification per approved trigger: the caller's own Problem or Solution reaching `pending_review`/`published`/`rejected`/`archived` — fired from `ProblemService`/`SolutionService` directly (no event/listener layer, matching this project's "only where genuinely decoupled" convention — none existed before this phase). Routes live under `/my/notifications*`, matching every other "caller's own resource" endpoint (`/my/problems`, `/my/solutions`), not the originally-sketched flat `/notifications` path.

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/api/v1/my/notifications` | required | paginated, newest-first (Laravel's own default `Notifiable::notifications()` ordering); `?per_page=` |
| GET | `/api/v1/my/notifications/unread-count` | required | `{unread_count}` — a plain `COUNT(*) WHERE read_at IS NULL`, not a denormalized counter |
| POST | `/api/v1/my/notifications/{id}/read` | required | idempotent (Laravel's own `markAsRead()` only writes `read_at` when still null); a missing/foreign id is `404`, never another user's row |
| POST | `/api/v1/my/notifications/read-all` | required | only the caller's own unread notifications |

Each item: `{id, type, status, problem: {id,slug,title,title_bn}\|null, solution: {id,slug,title,title_bn}\|null, link, read_at, created_at}`. `type` is a stable discriminator (`problem_status_changed`\|`solution_status_changed`), never the raw `App\Notifications\*` class-name Laravel stores in its own `type` column. No pre-rendered title/message string — matches this project's "backend returns raw data, frontend renders via `t()`" convention (e.g. `solutions.statuses.*`); the Nuxt app's own `notifications.messages.*` i18n keys build the bilingual sentence from `type`+`status`+the attached title. `link` points at the public `/problems/{slug}`\|`/solutions/{slug}` page only once `status` is `published` (a Problem's slug doesn't exist before then, and a Solution's own public detail page is published-gated too) — every other status links to the owner's own `/account/problems/{id}`\|`/account/solutions/{id}` instead, which is always reachable.

**Not implemented** (deliberately, this phase): email/push/SMS/browser notifications, notification preferences/settings, comment/builder/validation/solution-feedback notifications, digest notifications, notification analytics. See `docs/NOTIFICATIONS_DESIGN.md` for the full deferred list.

## 9. CMS (Public)

**Implemented** (Phase 5.17). Mirrors Category/Industry's exact conventions — plain string status (not a DB enum/boolean), published/active-only public scoping, no delete (admin status toggle only). See `docs/DATABASE_DESIGN.md` §10.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/pages/{slug}` | published only, `404` otherwise; `{id, title, title_bn, slug, body, body_bn, meta_title, meta_description, status, published_at, created_at, updated_at}` |
| GET | `/api/v1/faqs` | active only, ordered by `sort_order` then `id`; same shape as the admin resource — `{id, question, question_bn, answer, answer_bn, category, sort_order, status, created_at, updated_at}`; `category` is a plain free-text grouping label, **not** a relation to the Problem-domain `categories` table — grouping (when more than one is present) happens client-side |

## 10. Admin API (`/api/v1/admin/*`, role-gated)

Every route below requires `auth:sanctum` + the `admin` middleware (`EnsureUserIsAdmin`): `401` unauthenticated, `403` authenticated but not `admin`/`super_admin`.

### 10.1 User Management (implemented)

| Method | Endpoint | Request fields | Notes |
|---|---|---|---|
| GET | `/api/v1/admin/users` | query: `page`, `per_page` (max 100), `search`, `role`, `status`, `sort`, `direction` | `search` matches `name` or `email` (`LIKE`); `role`/`status` filter on exact value, silently ignored if not a valid value; `sort` is whitelisted to `created_at` only — no other column can be passed; `direction` is `asc` or `desc` (default `desc`) |
| GET | `/api/v1/admin/users/{id}` | — | 404 if the user doesn't exist |
| PUT | `/api/v1/admin/users/{id}/status` | `status` (`active`\|`inactive`) | `422` if this would deactivate the last active `super_admin` |
| PUT | `/api/v1/admin/users/{id}/role` | `role` (`user`\|`admin`\|`super_admin`) | `403` if the acting admin is not a `super_admin` and the change involves `super_admin` (granting *or* revoking it, including on their own account); `422` if this would demote the last active `super_admin` |

List/detail responses use `AdminUserResource`: `id`, `name`, `email`, `role`, `status`, `created_at`, `updated_at` — never `password` or `remember_token`.

### 10.2 Core Reference Data (implemented)

Same shape for Categories, Industries, and Locations. No `DELETE` endpoint anywhere — deactivate (`PUT .../status`) instead; see docs/DATABASE_DESIGN.md.

| Method | Endpoint | Request fields | Notes |
|---|---|---|---|
| GET | `/api/v1/admin/categories` | query: `page`, `per_page` (max 100), `search`, `status`, `parent_id`, `sort`, `direction` | `search` matches `name` or `name_bn`; `sort` whitelisted to `sort_order`\|`name`\|`created_at` (default `sort_order`) |
| POST | `/api/v1/admin/categories` | `name`, `name_bn`, `slug?`, `description?`, `description_bn?`, `icon?`, `parent_id?`, `status?`, `sort_order?` | omit `slug` to auto-generate it from `name`; `parent_id` must reference a root category (`422` otherwise) |
| GET | `/api/v1/admin/categories/{id}` | — | includes `children` (all statuses, unlike the public detail endpoint) |
| PUT | `/api/v1/admin/categories/{id}` | same as POST | `422` if `parent_id` is the category's own id, or if it already has subcategories |
| PUT | `/api/v1/admin/categories/{id}/status` | `status` (`active`\|`inactive`) | |
| GET | `/api/v1/admin/industries` | query: `page`, `per_page`, `search`, `status`, `sort`, `direction` | same `sort` whitelist as categories |
| POST | `/api/v1/admin/industries` | `name`, `name_bn`, `slug?`, `description?`, `description_bn?`, `status?`, `sort_order?` | |
| GET | `/api/v1/admin/industries/{id}` | — | |
| PUT | `/api/v1/admin/industries/{id}` | same as POST | |
| PUT | `/api/v1/admin/industries/{id}/status` | `status` (`active`\|`inactive`) | |
| GET | `/api/v1/admin/locations` | query: `page`, `per_page`, `search`, `status`, `type`, `parent_id`, `sort`, `direction` | same `sort` whitelist |
| POST | `/api/v1/admin/locations` | `name`, `name_bn`, `slug?`, `type`, `parent_id?`, `status?`, `sort_order?` | `parent_id` must match `type`'s required parent type (division→none, district→division, upazila→district), `422` otherwise |
| GET | `/api/v1/admin/locations/{id}` | — | |
| PUT | `/api/v1/admin/locations/{id}` | same as POST | `422` if changing `type` while the location has children |
| PUT | `/api/v1/admin/locations/{id}/status` | `status` (`active`\|`inactive`) | |

An auto-generated slug (POST/PUT with `slug` omitted) that would collide with an existing one returns `422` on `slug` rather than a database error — the caller can retry with an explicit slug.

### 10.3 Problem Moderation (implemented — Phase 4B)

| Method | Endpoint | Request fields | Notes |
|---|---|---|---|
| GET | `/api/v1/admin/problems` | query: `page`, `per_page`, `search`, `status`, `category_id`, `industry_id`, `location_id`, `sort` (`published_at`\|`created_at`), `direction` | all statuses |
| GET | `/api/v1/admin/problems/{id}` | — | `AdminProblemResource`: raw_submission, admin_notes, evidence, reports, reviewer, `is_featured`, `duplicate_of_id` (Phase 5.18 — admin-only, never on the public resource), `validation_summary` (aggregate counts only — no individual validations list/endpoint exists, per `docs/PROBLEM_VALIDATION_DESIGN.md` §15), `builder_count`/`builders` (`[{id, name, note}]` — richer than the public shape by `note` only, read-only, no admin action exists to remove/edit a commitment, per `docs/BUILDER_DOMAIN_DESIGN.md` §11), `unique_validators`/`multi_signal_count` (Phase 5.12 — dynamically computed at read time, never persisted, admin-only; distinct-user count and count of users holding 2+ signal types respectively; see `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §4/§7) |
| PUT | `/api/v1/admin/problems/{id}` | structured fields, same set as the owner's `PUT /my/problems/{id}` | any status; never touches `raw_submission` |
| PUT | `/api/v1/admin/problems/{id}/status` | `status` (`published`\|`rejected`\|`archived`), `reason` (required if `rejected`) | whitelisted target status, current-status-validated: `pending_review`→`published`/`rejected`, `published`→`archived` only; `422` on any other transition |
| PUT | `/api/v1/admin/problems/{id}/featured` | `is_featured` (boolean) | **implemented (Phase 5.18)** — a plain toggle, independent of lifecycle status; `422` if the problem isn't currently `published` (featuring an unpublished problem would have no public meaning) |
| POST | `/api/v1/admin/problems/{id}/merge` | `duplicate_of_id` (int) | **implemented (Phase 5.18)** — "Merge into duplicate," an alternative outcome to Approve/Reject; only valid while `status=pending_review` (`422` otherwise); `duplicate_of_id` must reference an existing, different problem that is not itself already a duplicate (`422` on self-merge or a duplicate chain); on success sets `duplicate_of_id`, `status=archived`, `reviewed_by`/`reviewed_at` — one-way, no unmerge endpoint |
| POST | `/api/v1/admin/problems/{id}/suggestions/category/approve` | `name`, `name_bn`, `slug?`, `parent_id?` (root category) | turns the submitter's `suggested_category` into a real, `active` Category (same rules as `POST /admin/categories`) and assigns it to the problem, clearing the suggestion — one transaction; `422` if there's no pending suggestion or the generated slug is taken |
| POST | `/api/v1/admin/problems/{id}/suggestions/location/approve` | `name`, `name_bn`, `slug?`, `type`, `parent_id?` | same for `suggested_location`, with the division → district → upazila hierarchy check from `POST /admin/locations` |
| DELETE | `/api/v1/admin/problems/{id}/suggestions/{kind}` | `kind` = `category`\|`location` | dismisses the suggestion (text discarded, nothing created); `422` if none is pending. Assigning an existing option via `PUT /admin/problems/{id}` (or the owner's `PUT /my/problems/{id}`) with a non-null `category_id`/`location_id` also clears the matching suggestion |
| GET | `/api/v1/admin/problems/{id}/evidence` | — | all evidence (visible + hidden) |
| POST | `/api/v1/admin/problems/{id}/evidence` | `type`, `description?`, `url?`, `file?` | admin-added evidence |
| PUT | `/api/v1/admin/problems/{id}/evidence/{evidenceId}` | `type?`, `description?`, `url?` | |
| PUT | `/api/v1/admin/problems/{id}/evidence/{evidenceId}/status` | `status` (`visible`\|`hidden`) | no delete endpoint |
| GET | `/api/v1/admin/problems/{id}/comments` | — | **implemented (Phase 5.20)** — all statuses (including hidden), top-level with replies nested one level, for the visibility-only admin panel (`docs/COMMENT_DOMAIN_DESIGN.md` §11) |
| PUT | `/api/v1/admin/problems/{id}/comments/{commentId}/status` | `status` (`visible`\|`hidden`) | same hide/unhide shape as evidence above; no delete endpoint — only the comment's own author can delete it, via the public endpoint |
| GET | `/api/v1/admin/problem-reports` | query: `page`, `per_page`, `status` | |
| GET | `/api/v1/admin/problem-reports/{id}` | — | |
| PUT | `/api/v1/admin/problem-reports/{id}/status` | `status` (`open`\|`reviewed`\|`dismissed`) | sets `resolved_by`/`resolved_at` when leaving `open` |

`is_featured`/`duplicate_of_id` (feature toggle, merge-into-duplicate) are **implemented** — see the `/featured`/`/merge` rows above and `docs/PROBLEM_DOMAIN_DESIGN.md`'s Phase 5.18 status note.

### 10.4 Dashboard (implemented — Phase 5.15)

`GET /api/v1/admin/dashboard` — admin-only (same `auth:sanctum` + `admin` route-group gate as every other endpoint in this section), no request parameters. Every field is a live `COUNT`/`GROUP BY` query computed at request time — no `analytics_daily_stats` table, no cache/Redis layer (see `docs/ADMIN_MODULES.md` §2 and `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §12 for why). Response:

```json
{
  "success": true, "message": "OK",
  "data": {
    "total_users": 42, "total_problems": 130,
    "problems_by_status": { "draft": 10, "pending_review": 5, "published": 100, "rejected": 8, "archived": 7 },
    "validated_problems": 60,
    "validation_totals": { "have_problem": 80, "need_solution": 55, "willing_to_pay": 20 },
    "unique_builders": 15,
    "solutions_by_status": { "draft": 3, "pending_review": 2, "published": 40, "rejected": 1, "archived": 4 },
    "top_categories": [{ "id": 1, "name": "E-commerce", "name_bn": "...", "slug": "e-commerce", "count": 22 }],
    "top_locations": [{ "id": 1, "name": "Dhaka", "name_bn": "...", "slug": "dhaka-division", "count": 40 }]
  }
}
```

`validated_problems`/`unique_builders` are `COUNT(DISTINCT ...)`, never the raw row count (a problem with 3 validation rows, or a builder with 3 commitments, each counts once). `top_categories`/`top_locations` are capped at 5, ordered by published-problem count descending. Page views, submission/validation velocity, and a "trending problems" list are **not implemented** — see `docs/ADMIN_MODULES.md` §2 for the full deferred list and why.

### 10.5 Analytics (implemented — Analytics Foundation & Product Analytics phase)

`GET /api/v1/admin/analytics` — admin-only (same `auth:sanctum` + `admin` gate). **No public analytics endpoint exists anywhere in this API.** `?days=7|30|90` (default `30`; any other value silently falls back to the default, same loosely-validated-filter convention as every other admin list endpoint's `?status=`). See `docs/ANALYTICS_DESIGN.md` for the full event model, approved event list, and privacy rules. Response:

```json
{
  "success": true, "message": "OK",
  "data": {
    "days": 30, "from": "2026-09-06", "to": "2026-10-05",
    "total_users": 42, "new_users": 5, "active_users": 18,
    "new_problems": 12, "problems_submitted_for_review": 9, "published_problems": 7,
    "validations": { "created": 30, "retracted": 2 },
    "builder_commitments": { "created": 4, "retracted": 1 },
    "new_solutions": 6, "solutions_submitted_for_review": 5, "published_solutions": 3,
    "solution_signals": { "created": 15, "retracted": 1 },
    "solution_feedback": { "created": 8, "deleted": 0 },
    "comments": { "created": 22, "deleted": 1 },
    "problem_views": 310, "solution_views": 140,
    "problem_searches": 60, "solution_searches": 25
  }
}
```

`total_users` is the only all-time snapshot field (mirrors `/dashboard`'s own `total_users`); every other field is scoped to `[from, to]`. `active_users` is `COUNT(DISTINCT user_id)` across every tracked event in range — a user who triggers several events still counts once; guest (null-`user_id`) events never count toward it. No per-event-row listing, no per-user activity timeline, no search-term content is ever returned — aggregate counts only.

### 10.6 CMS (implemented — Phase 5.17)

Mirrors `CategoryController`'s exact CRUD shape — no delete, status toggle only. See `docs/DATABASE_DESIGN.md` §10.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/admin/cms/pages` | paginated, `?search=` (title/title_bn), `?status=` |
| POST | `/api/v1/admin/cms/pages` | `{title, title_bn, body, body_bn, slug?, meta_title?, meta_description?, status?}` — slug auto-generated from title if omitted |
| GET | `/api/v1/admin/cms/pages/{id}` | full detail, any status |
| PUT | `/api/v1/admin/cms/pages/{id}` | same fields as create |
| PUT | `/api/v1/admin/cms/pages/{id}/status` | `{status}` — `draft`\|`published`; first transition to `published` sets `published_at` |
| GET | `/api/v1/admin/cms/faqs` | paginated, `?search=` (question/question_bn), `?status=` |
| POST | `/api/v1/admin/cms/faqs` | `{question, question_bn, answer, answer_bn, category?, sort_order?, status?}` |
| GET | `/api/v1/admin/cms/faqs/{id}` | full detail, any status |
| PUT | `/api/v1/admin/cms/faqs/{id}` | same fields as create |
| PUT | `/api/v1/admin/cms/faqs/{id}/status` | `{status}` — `active`\|`inactive` |

No `DELETE` endpoint for either — status toggle only, same as Category/Industry/Location. `faqs.category` is a plain string grouping label, never a foreign key to the Problem-domain `categories` table.

### 10.6a "Can You Solve This?" Curation (implemented)

Mirrors `Admin\FaqController`'s exact CRUD shape — no delete, status toggle only. See `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/admin/problem-challenges` | paginated, `?status=` |
| POST | `/api/v1/admin/problem-challenges` | `{problem_id, title?, title_bn?, intro?, intro_bn?, starts_at?, ends_at?, sort_order?, status?}` — `problem_id` must reference a **published** Problem (`422` on `problem_id` otherwise, same validation-not-silent-failure discipline as every other cross-entity reference in this API); `ends_at` must be after `starts_at` when both are given |
| GET | `/api/v1/admin/problem-challenges/{id}` | full detail, any status |
| PUT | `/api/v1/admin/problem-challenges/{id}` | same fields as create, all optional |
| PUT | `/api/v1/admin/problem-challenges/{id}/status` | `{status}` — `active`\|`inactive` |

### 10.6b Weekly Challenge Curation (implemented)

Mirrors `Admin\FaqController`'s exact CRUD shape — no delete, status toggle only. See `docs/WEEKLY_CHALLENGE_DESIGN.md`.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/admin/weekly-challenges` | paginated, `?status=`\|`?search=` |
| POST | `/api/v1/admin/weekly-challenges` | `{problem_id, title, title_bn, description?, description_bn?, week_start, week_end, sort_order?, status?}` — `problem_id` must reference a **published** Problem (`422` otherwise); `week_end` must be after `week_start`; no overlapping *active* challenge is allowed (`422` on `week_start` otherwise — see `docs/WEEKLY_CHALLENGE_DESIGN.md` §3) |
| GET | `/api/v1/admin/weekly-challenges/{id}` | full detail, any status |
| PUT | `/api/v1/admin/weekly-challenges/{id}` | same fields as create |
| PUT | `/api/v1/admin/weekly-challenges/{id}/status` | `{status}` — `draft`\|`active`\|`archived`; activating is also checked for overlap |

No `DELETE` endpoint — status toggle only. Selecting a non-published Problem is rejected at write time; separately, if a Problem *becomes* unpublished/archived after being selected, the **public** endpoint (`GET /api/v1/can-you-solve-this`) stops exposing it immediately — re-checked live on every public read, not just enforced once at creation.

### 10.6c Site Settings (implemented — Phase 5.38)

See `docs/SEO_AND_TRACKING_DESIGN.md`.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/admin/site-settings` | same shape as the public `GET /api/v1/site-settings` (§7.2) |
| PUT | `/api/v1/admin/site-settings` | partial update: only the keys sent change, and `null` (or `[]` for `social_profile_urls`) clears a key. Unknown keys are ignored. Returns the full map. Strict formats (`GTM-…`, `G-…`, digits-only Pixel ID, `@handle`, http(s) URLs, alphanumeric verification tokens) give per-field `422`s. IDs are whitespace-stripped and GA/GTM uppercased before validation. Records `updated_by`. |

### 10.7 Not implemented yet

| Method | Endpoint | Notes |
|---|---|---|
| GET/POST/PUT/DELETE | `/api/v1/admin/tags` `/{id}` | CRUD |
| GET | `/api/v1/admin/builders` | not implemented — a dedicated builder-directory screen; today's read-only builder visibility lives inside `/admin/problems/{id}` instead (§10.3, `docs/BUILDER_DOMAIN_DESIGN.md`) |
| GET/POST | `/api/v1/admin/solutions*` | **implemented** — see §6 above (`docs/SOLUTION_DOMAIN_DESIGN.md`). No admin UI exists yet, backend only. |
| GET/PUT | `/api/v1/admin/settings` (scoring weights, feature flags) | still not built. The `settings` table now exists, but only the SEO/tracking keys are allowlisted (§10.6c); scoring weights would be new keys there |
| GET | `/api/v1/admin/audit-logs` | |

## 11. Rate Limiting

- Auth endpoints: throttled against brute force (`throttle:6,1`) — **implemented (Phase 5.7)** on `POST /auth/login`, `/auth/register`, `/auth/forgot-password` and `/auth/reset-password` (Laravel's built-in `ThrottleRequests`, keyed by IP for these guest routes; no named `RateLimiter` needed). Every attempt counts, including failed validation and CSRF-rejected ones. `POST /auth/logout` is not throttled.
- Public write endpoints: **implemented (Phase 5.33)** via named limiters defined in `AppServiceProvider::configureRateLimiting()`. Keyed per authenticated user (`user:{id}`), falling back to IP for guests. Each pairs a per-minute burst cap with a per-hour ceiling (separate counters). Every attempt counts, including `422`s.

| Limiter | Limits | Routes |
|---|---|---|
| `throttle:comments` | 10/min, 60/hour | `POST/PUT/DELETE /problems/{id}/comments[/{commentId}]` |
| `throttle:submissions` | 5/min, 30/hour | `POST /problems`, `POST /problems/{id}/report`, `POST /problems/{id}/solutions`, `POST /my/problems/{id}/submit`, `POST /my/problems/{id}/evidence`, `POST /my/solutions/{id}/submit` |
| `throttle:reactions` | 30/min, 300/hour | `POST/PUT/DELETE /problems/{id}/validations[/{signalType}]`, `POST/DELETE /problems/{id}/builders`, `POST/PUT/DELETE /solutions/{id}/signals[/{signalType}]`, `POST/PUT/DELETE /solutions/{id}/feedback` |
| `throttle:social-card-track` | 30/min | `POST /social-cards/track` (guest-accessible, so in practice per IP) |

  Limits are shared within a limiter — e.g. creating a Problem and a Solution both draw from the same `submissions` budget. Owner edits/deletes of their own Problems/Solutions (`PUT/DELETE /my/...`), profile updates and notification read-marking are not throttled.
- A throttled request returns `429` in the standard envelope — `{success: false, message: "Too many attempts. Please try again later.", errors: {}}` (via a `ThrottleRequestsException` render handler in `bootstrap/app.php`) — with `Retry-After` and `X-RateLimit-*` headers preserved.

## 12. Conventions

- All list endpoints paginate (default 20, max 100).
- All timestamps in ISO 8601, UTC, converted client-side for display.
- Bilingual fields (`title`/`title_bn`, etc.) are always both returned by Resources; the frontend picks the active locale field, so no `?locale=` query param is needed for content — only UI strings are locale-switched client-side.
