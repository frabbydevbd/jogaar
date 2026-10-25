# Jogaar Bangladesh — Analytics Design

**Status: IMPLEMENTED (Analytics Foundation & Product Analytics phase).** Analytics was previously, deliberately deferred — every domain design doc that ever mentioned `analytics_events`/`analytics_daily_stats` (Problem, Builder, Solution Feedback, Problem Opportunity) explicitly called them "purely aspirational," "specified in `DATABASE_DESIGN.md` §9... not implemented. No migration, no model, no job." This phase builds the first real version.

## 1. Audit Before Implementation

Confirmed via direct inspection (not assumed from docs): no `analytics_events`/`analytics_daily_stats` migration, no `App\Models\Analytics*`, no analytics service, no tracking middleware, no admin analytics route, anywhere in the codebase. `app/Console` has no commands beyond the default `inspire` stub — no scheduler infrastructure exists. `.env` conventions are `QUEUE_CONNECTION=sync`, no Redis, no cache store beyond file — confirmed by `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §12's own prior audit, re-confirmed here. `Admin\DashboardController`/`DashboardService` (Phase 5.15) already exist, live-querying existing domain tables with no persisted snapshot — the one directly relevant precedent this phase follows.

## 2. Principles

First-party, internal-to-Laravel/MySQL product analytics only. No Google Analytics, Mixpanel, Segment, PostHog, or any external tracking package — none was requested, none was added *in this phase*. (GA4 / GTM / Meta Pixel were added later, at the user's request, as a separate marketing-side concern that doesn't touch `analytics_events`. See `docs/SEO_AND_TRACKING_DESIGN.md`.) No opportunity score, traction score, builder/user/solution-quality score, trending ranking, or leaderboard — analytics only reports observed activity; it does not compute or persist a derived "which Problem is best" judgment (the same boundary every prior domain doc already drew, see `BUILDER_DOMAIN_DESIGN.md` §13, `SOLUTION_FEEDBACK_ADOPTION_DESIGN.md`'s own repeated refusal to blend signals into one number).

## 3. Data Model

A single `analytics_events` table (`docs/DATABASE_DESIGN.md` §9) — `id`, `user_id` (nullable), `event_name` (plain string, not a DB enum — this project has never used one, see `categories.status`/`users.status`/every other status column), `entity_type`/`entity_id` (nullable), `metadata` (nullable JSON), `occurred_at`, timestamps. Leaner than `DATABASE_DESIGN.md` §9's original sketch (no `session_id`/`referrer`/`device`/`country` — nothing in this codebase has ever populated any of them, and this phase's own task specified a leaner field set). Never stores passwords, tokens, raw request bodies, or more personal data than a `user_id` reference — `metadata` only ever holds small, event-specific extras (e.g. `{signal_type: 'have_problem'}`), never a search query's raw text (see §6).

`App\Models\AnalyticsEvent::EVENT_NAMES` is the fixed, code-level vocabulary — the only 20 values `event_name` is ever written with (enforced by convention, not a DB constraint, consistent with every other string-status column in this schema).

## 4. Tracked Events (exactly the approved 20, nothing more)

Problems: `problem_created`, `problem_submitted_for_review`, `problem_published`.
Problem validation: `problem_validation_created`, `problem_validation_retracted`.
Builder: `builder_commitment_created`, `builder_commitment_retracted`.
Solutions: `solution_created`, `solution_submitted_for_review`, `solution_published`.
Solution signals: `solution_signal_created`, `solution_signal_retracted`.
Solution feedback: `solution_feedback_created`, `solution_feedback_deleted`.
Discovery: `problem_search`, `solution_search`, `problem_view`, `solution_view`.
Comments: `comment_created`, `comment_deleted`.

No UI-click tracking (button hovers, component renders, API health checks, admin page loads, keystrokes) — none of that was built.

### Why these 20, and not more (and not fewer)

Every one of these already has no other persisted record once it's retracted/deleted (`problem_validations`/`problem_builders`/`solution_signals`/`solution_feedback`/`problem_comments` rows are hard-deleted on retraction — see each domain's own "no history, no soft delete" rule), so `analytics_events` is the *only* place a "how many retractions happened in this period" metric can ever be answered from. The "created" counterparts are also recorded (not just derived from the still-existing row's own `created_at`) so the admin `/analytics` page has one uniform query shape (`WHERE event_name = ... AND occurred_at BETWEEN ...`) across every metric, rather than 20 different ad-hoc `GROUP BY` queries against 8 differently-shaped tables. `problem_view`/`solution_view`/`problem_search`/`solution_search` have no other persisted record at all — these are the one place this table is genuinely load-bearing, not merely a parallel log.

### Where each event is recorded (Service-first, not Controller-first)

`ProblemService::create()`/`submitForReview()`/`transitionStatus()` (only on the `published` branch — `rejected`/`archived` transitions through this method are not approved events), `mergeIntoDuplicate()` is unaffected (it's an `archived` outcome, but not one of the three approved Problem events); `ProblemValidationService::create()`/`delete()`; `ProblemBuilderService::create()`/`delete()`; `SolutionService::create()`/`submitForReview()`/`publish()`; `SolutionSignalService::create()`/`delete()`; `SolutionFeedbackService::create()`/`deleteOwn()`; `ProblemCommentService::create()`/`delete()`. Every `delete()`/retraction method only records an event when a row was *actually* deleted — each one is already idempotent (a repeat call on an already-gone row is a documented no-op), so no duplicate retraction event is ever recorded for a repeat call.

`problem_search`/`solution_search`/`problem_view`/`solution_view` are recorded in `ProblemController`/`SolutionController` directly (`index()`/`show()`), not inside `ProblemService`/`SolutionService` — these Service methods are also called from admin/internal contexts that must never count as a public view, so the view/search distinction belongs at the public controller boundary, not buried inside a shared Service method. A search is only recorded when a real `?search=` term is present — a plain category/industry/location filter-only browse is not a search.

## 5. Architecture

`App\Services\AnalyticsService::record()` is the single place anything is ever written to `analytics_events`. No Event/Listener layer was introduced — `app/Events`/`app/Listeners` don't exist anywhere in this codebase (confirmed by audit), and this project's own established convention for exactly this kind of cross-cutting write (see `docs/NOTIFICATIONS_DESIGN.md`'s identical decision for `ProblemStatusChanged`/`SolutionStatusChanged`) is direct integration into the existing Service, not new infrastructure. `record()` wraps its insert in try/catch and reports (never throws) any failure — a transient `analytics_events` write failure can never fail the Problem/Solution/validation/etc. action it's attached to (verified by `AnalyticsEventTest::test_problem_submission_still_succeeds_if_analytics_recording_throws()`, which drops the table mid-test and confirms the Problem submission still returns `201`).

No queue was introduced for this — `QUEUE_CONNECTION=sync` project-wide, and a synchronous insert into a small, simple, indexed table on an already-authenticated write path is not a measured performance problem. No Redis was introduced.

## 6. Privacy

Admin `/analytics` (§8 below) returns aggregate counts only — never a raw event listing, never a per-user activity timeline, never an individual's search terms. This is enforced by what the endpoint actually queries (`COUNT`/`GROUP BY`/`COUNT(DISTINCT user_id)` only — `AnalyticsService` has no method that returns individual rows) and reinforced by what's stored in the first place: `problem_search`/`solution_search` events are recorded with `metadata = null` — the raw query text is deliberately never persisted, even though nothing in this phase's own privacy rule technically forbade storing it (the rule is "don't expose it," but the simpler, safer choice is to not collect it at all when no approved metric needs it — "top search terms" was never on the approved metric list). `expected_budget`/`expected_price` (private validation/signal amounts) are never copied into `analytics_events.metadata` — only `signal_type` is.

No public analytics endpoint exists — confirmed by `AdminAnalyticsTest::test_no_public_analytics_endpoint_exists()` and the simple fact that the only route ever registered is `GET /api/v1/admin/analytics`, gated by the same `auth:sanctum` + `admin` group as every other admin-only endpoint.

## 7. Aggregation — no `analytics_daily_stats` table

Audited and deliberately not built. This project's own repeated "dynamic aggregation, revisit only if a real load problem is observed" posture (`docs/PROBLEM_OPPORTUNITY_DESIGN.md` §12, `Admin\DashboardController`'s own live-query `/dashboard`) applies identically here: current event volume is early-stage-product-small, there is no scheduler/cron infrastructure in this codebase to safely run a daily rollup job, and `AnalyticsService::summary()` answers every approved metric with a handful of indexed `COUNT`/`GROUP BY` queries scoped to the requested date range — fast enough at today's scale, and `(event_name)`/`(entity_type, entity_id)`/`(occurred_at)` are all indexed. Revisit only once a real query-time cost is actually measured, not preemptively.

## 8. Admin Analytics — `GET /api/v1/admin/analytics`

`?days=7|30|90` (default 30; any other value silently falls back, same loosely-validated-filter convention as every other admin list endpoint's `?status=`). Returns `{days, from, to, total_users, new_users, active_users, new_problems, problems_submitted_for_review, published_problems, validations: {created, retracted}, builder_commitments: {created, retracted}, new_solutions, solutions_submitted_for_review, published_solutions, solution_signals: {created, retracted}, solution_feedback: {created, deleted}, comments: {created, deleted}, problem_views, solution_views, problem_searches, solution_searches}`. `total_users` is the only all-time-snapshot field (mirrors `/dashboard`'s own identical field); everything else is scoped to `[from, to]`. See `docs/API_DOCUMENTATION.md` §10.5 for the full response shape and `docs/ADMIN_MODULES.md` §2a for the frontend page.

Admin frontend: `admin/src/modules/analytics/{stores/analytics.js, views/Analytics.vue}`, a 7/30/90-day range toggle + KPI cards, mirroring `modules/dashboard`'s exact existing conventions (same `apiRequest()` usage, same loading/error/card patterns) — no new admin UI library, no chart library introduced (plain number cards, same as `/dashboard`).

## 9. Explicitly Deferred (not built this phase)

Opportunity score, weighted opportunity score, traction score, trending ranking, leaderboard, solution quality score, builder score, user score, AI analytics, revenue/payment analytics, verified-usage tracking, any external analytics service, public analytics UI, a per-user activity timeline/surveillance dashboard, `analytics_daily_stats`, Redis/caching, a scheduled aggregation job, outbound click tracking (`website_click`/`demo_click` — still named only in `SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §20 as a future candidate, not built here), top-search-terms reporting, and any tracking trigger beyond the 20 approved above (e.g. per-click UI instrumentation, admin page-load tracking).
