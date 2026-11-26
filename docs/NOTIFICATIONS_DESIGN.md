# Jogaar Bangladesh — Notifications Design

**Status: IMPLEMENTED (Notifications Foundation + First Trigger phase).** Built in a single phase, not preceded by a separate architecture-review document — the task's own prompt already specified data model, triggers, API shape, and explicit scope boundaries in enough detail that no open design questions remained.

## 1. What Existed Before This Phase

`App\Models\User` already used Laravel's `Notifiable` trait (confirmed via audit), but nothing else: no `notifications` table/migration, no `App\Notifications\*` classes, no routes, no frontend. `docs/DATABASE_DESIGN.md` §8 and `docs/API_DOCUMENTATION.md` §8 had sketched a notifications table/API shape, both explicitly marked "not implemented yet" — this phase builds exactly what those sketches proposed, not a redesign.

## 2. Data Model

Laravel's own standard database-notifications table — `id` (uuid), `type`, `notifiable_type`/`notifiable_id` (morph), `data` (text, cast to array), `read_at` (nullable), timestamps. No custom notification entity. See `docs/DATABASE_DESIGN.md` §8 for the column table.

`data` stores stable, structured keys only — `event` (a discriminator: `problem_status_changed`\|`solution_status_changed`), `status` (the new status string), and the minimal identifying fields for the attached Problem/Solution (`{problem,solution}_{id,slug,title,title_bn}`). No pre-rendered English/Bangla sentence is ever stored — this project's own established convention is "backend returns raw data, frontend renders labels via `t()`" (e.g. `solutions.statuses.*`, `CommentSection.vue`'s own i18n-driven labels), and notifications follow the identical pattern via the Nuxt app's `notifications.messages.<event>.<status>` i18n keys.

## 3. Triggers (First Phase Scope)

Exactly two triggers, both status-change notifications to the content's own owner:

- **Problem** reaching `pending_review` (via `ProblemService::submitForReview()`), `published`/`rejected` (via `ProblemService::transitionStatus()`), or `archived` (via `transitionStatus()` for the published→archived path, or `mergeIntoDuplicate()` for the pending_review→archived "merge into duplicate" path).
- **Solution** reaching `pending_review` (via `SolutionService::submitForReview()`), `published` (via `publish()`), `rejected` (via `reject()`), or `archived` (via `archive()`).

Every one of these methods already validates the *current* status before transitioning (throwing `ValidationException` otherwise) — so by the time `->notify()` is called, a real transition has always occurred. No separate "did status actually change" check was needed on top of that existing guard; an admin editing an unrelated field (e.g. `is_featured`) or an owner editing their own draft never reaches any of these methods, so no notification fires for those paths either — verified by `NotificationTest::test_admin_edits_to_unrelated_fields_do_not_create_a_notification()` and the "invalid transition" test.

Integration is direct — a `->notify()` call inside the existing Service method, not a new Event/Listener pair. `app/Events`/`app/Listeners` don't exist anywhere in this codebase (confirmed via audit), so introducing one merely for this feature would have been new architecture the project doesn't otherwise use, which the phase's own instructions explicitly ruled out.

## 4. API

`/my/notifications*` — not the originally-sketched flat `/notifications` or the task prompt's own illustrative `/account/notifications`, matching this project's actual established convention: every "the caller's own X" endpoint already lives under `/my/*` (`/my/problems`, `/my/solutions`), while `/account/*` is reserved for the Nuxt *frontend's* page routes only (`/account/problems` page calls the `/my/problems` API, same split applied here).

- `GET /my/notifications` — paginated, newest-first.
- `GET /my/notifications/unread-count` — `{unread_count}`, a plain count query, not a denormalized counter (consistent with this project's "no denormalized counters, dynamic aggregation only" rule).
- `POST /my/notifications/{id}/read` — idempotent (Laravel's own `markAsRead()` no-ops once `read_at` is already set); a missing or another user's id is a `404`, never a `403` — same not-found-not-forbidden convention as every other owned-resource lookup, and structurally guaranteed here since `NotificationService` only ever queries through `$user->notifications()`, never a bare `DatabaseNotification::query()`.
- `POST /my/notifications/read-all` — scoped to `$user->unreadNotifications`, can never touch another user's rows.

`NotificationResource` exposes `{id, type, status, problem, solution, link, read_at, created_at}` — never the raw `type` column (an internal `App\Notifications\*` class name) or the raw `notifiable_type`/`notifiable_id` columns.

### `link` resolution

A Problem's slug is only assigned once it's published (`ProblemService::ensureSlug()` is a no-op without a title, and title itself is deferred until AI/admin structuring); a Solution's public `/solutions/{slug}` page is published-gated too (`SolutionController::show()`). So `link` points at the public `/problems/{slug}`\|`/solutions/{slug}` page only when `status === 'published'` with a real slug present — every other status links to the owner's own `/account/problems/{id}`\|`/account/solutions/{id}` instead, which is always reachable regardless of status.

## 5. Frontend

- `modules/notifications/stores/notifications.js` — a new business module store (per `docs/PROJECT_ARCHITECTURE.md` §7.1's "a new business module gets its own store" convention), owning `list`/`meta`/`unreadCount` and the four API actions. `markAsRead()`/`markAllAsRead()` patch state locally rather than re-fetching, same convention as `solutionsStore`'s signal/feedback actions.
- `pages/account/notifications/index.vue` — list, unread/read visual distinction, mark-one/mark-all read, pagination, loading/empty/error states. Clicking a row marks it read and navigates to its `link`. Same client-only `onMounted`-fetch pattern as `pages/account/solutions/index.vue` (an authenticated-only page has no SEO reason to be SSR-awaited).
- `layouts/default.vue` — an unread-count badge on the header's avatar button and inside its dropdown's new "Notifications" link, fetched once per app load (client-only, guarded on `authStore.user`) — reuses the same Pinia store instance the notifications page itself reads, so marking things read anywhere updates the header badge with no extra request. No other part of the header was redesigned.

## 6. Security

- Every list/count/mark-read/mark-all-read query is scoped through `$user->notifications()`/`$user->unreadNotifications()` — there is no code path that can read or mutate another user's notification.
- `guest` → `401` on every `/my/notifications*` route (inside the existing `auth:sanctum` group).
- No mass-assignment surface: `toDatabase()` on each Notification class builds a fixed array from the Problem/Solution model's own attributes, never from request input.
- No private data leak: `data` only ever contains a status string and a problem/solution's public id/slug/title — never another user's email, the notifiable's own id/type, or any moderation-only field.

## 3a. Owner-facing triggers + e-mail (2026-10-25)

So a submitter actually hears back (the main reason they'd return), two triggers to the **problem's owner** were added, and e-mail joined the database channel for the outcomes people wait on. Users have no stored language, so every e-mail is bilingual (Bangla first, then English; `Notifications\Concerns\BilingualMail`), with links built from `config('app.frontend_url')`.

| Notification | When | `event` / `status` | Channels | Link |
|---|---|---|---|---|
| `ProblemStatusChanged` | as before | `problem_status_changed` / the status | database; **+ mail when `pending_review` (a "we received it" confirmation that also explains what happens next), `published` or `rejected`** — not `archived` | as before |
| `SolutionStatusChanged` | as before | `solution_status_changed` / the status | database; **+ mail when `pending_review` (received), `published` or `rejected`** — not `archived`. Solutions have no rejection reason field, so the rejection mail gives general guidance | as before |
| `BuilderJoinedProblem` (new) | someone else commits "I'm building this" (`ProblemBuilderService::create()`; not when the owner commits to their own problem) | `builder_joined` / `new` | database + mail | `/problems/{slug}` |
| `SolutionPublishedForProblem` (new) | a solution to their problem is published (`SolutionService::publish()`; not when they wrote the solution themselves) | `solution_for_problem` / `published` | database + mail | `/solutions/{slug}` |

All of these are sent through `App\Support\SafeNotifier::send()`: the database notification is always stored, and the mail channel is attempted separately — a mail failure (SMTP down, bad credentials) is `report()`ed to the log and never fails the action that triggered it (e.g. an admin's Publish). Sent synchronously; there is still no queue worker. Mail uses the existing `MAIL_*` setup (the same one password reset needs) — no new service or cost. Frontend messages live under `notifications.messages.{event}.{status}`; the submit page tells the submitter they'll hear back (step 4 + success text), and the homepage's "What do you get by sharing your problem?" section (`#why-share`, below the hero) spells out what a submitter gets — only promises the product keeps, with an explicit note that a solution isn't guaranteed.

## 3b. Opt-out, unsubscribe, admin alerts (2026-10-27)

- **Opt-out:** `users.email_notifications` (default on). `SafeNotifier` skips the mail channel for an opted-out user — the database notification is still stored. Switched from the profile page (`PUT /user/notification-preferences`) or the **signed one-click unsubscribe link** that `BilingualMail` adds to every owner-facing e-mail (`GET /email/unsubscribe/{user}`, no login, lands on `/email-unsubscribed`).
- **Admin alerts:** `NewSubmissionForReview` e-mails every active admin when a problem is submitted (including a legacy draft sent for review) or a solution is sent for review, linking to `{ADMIN_URL}/problems/{id}` / `/solutions/{id}`. It implements `Contracts\OperationalNotification`, so it ignores the recipient's own opt-out and carries no unsubscribe link. E-mail only — the admin panel has no inbox.

## 7. Explicitly Deferred (not built this phase)

Push/browser/SMS notifications, e-mail beyond the three cases in §3a, notification preferences/settings (including an e-mail opt-out), comment notifications, validation notifications, solution feedback notifications, digest notifications, notification analytics, any additional trigger beyond the two approved above (e.g. comment replies, builder commitments, evidence status). All of these are future phases, not decided here.
