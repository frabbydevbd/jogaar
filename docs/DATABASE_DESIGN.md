# Jogaar Bangladesh — Database Design

MySQL, normalized relational design, foreign keys enforced, soft deletes only where a real business need exists (content moderation history, undo for admin actions).

## 1. Entity Overview

```
users ──< problem_builders >── problems   (implemented, Phase 4F.1 — see §5)
users ──< solutions >── problems          (schema + API implemented, Phase 5.1/5.2 — see §5)
  │
  ├──< problems >── categories, industries, locations
  │       │
  │       ├──< problem_tag >── tags
  │       ├──< problem_validations
  │       ├──< problem_comments
  │       ├──< problem_evidence
  │       ├──< problem_reports
  │       ├──< problem_builders
  │       ├──< solutions
  │       └──< ai_jobs ──< ai_logs
  │
  ├──< notifications
  └──< admin_audit_logs

builders (profile) — deferred, not implemented; see docs/BUILDER_DOMAIN_DESIGN.md §14

cms_pages, faqs, settings — standalone content modules
analytics_events — standalone, append-only
```

## 2. Core Tables

### `users`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar | |
| email | varchar unique | index |
| phone | varchar nullable unique | BD phone format |
| password | varchar | |
| role | varchar, one of `user`\|`builder`\|`admin`\|`super_admin`, default `user` | index |
| status | varchar, one of `active`\|`inactive`, default `active` | index |
| avatar_path | varchar nullable | |
| preferred_locale | enum(`bn`,`en`) default `bn` | |
| email_verified_at | timestamp nullable | |
| last_login_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

Admin users reuse `users` with `role` = `admin`/`super_admin`, plus a separate `admin_permissions` pivot if granular permissions are needed later (start with role-based, upgrade only if required).

**Implementation note (Authentication phase):** `role` is a plain indexed `VARCHAR`, not a native MySQL `ENUM` — a later phase can add `builder` (or any new role) with no migration to alter a column type, only an app-level constant. Allowed values are enforced in code (`App\Models\User::ROLE_*` constants), not at the database level. Only `user`, `admin`, and `super_admin` are active today; `builder` is reserved for the Phase 4 Builder System.

**Implementation note (User System phase):** `status` replaces the originally-sketched `is_active` boolean — same plain-`VARCHAR` reasoning as `role` (`App\Models\User::STATUS_*` constants). An inactive user is excluded at the authentication layer itself (`AuthenticationService::login()` passes `status => active` as an extra `Auth::attempt()` credential, so `EloquentUserProvider` never even retrieves an inactive user), not just blocked after the fact.

### `categories` — implemented (Core Reference Data step)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar | |
| name_bn | varchar | |
| slug | varchar unique | index; always generated from `name`, never `name_bn` |
| description | text nullable | |
| description_bn | text nullable | |
| icon | varchar nullable | |
| parent_id | bigint nullable FK→categories.id, `nullOnDelete` | index; capped at **two levels** — a category's parent must itself be a root category (`parent_id IS NULL`), enforced in `StoreCategoryRequest`/`UpdateCategoryRequest`, not the schema |
| status | varchar, one of `active`\|`inactive`, default `active` | index — same plain-string reasoning as `users.role`/`status` |
| sort_order | unsigned int default 0 | index |
| created_at / updated_at | timestamp | |

A category with existing subcategories cannot itself be given a parent (would silently create a third level) — also enforced in the Update request, not the schema.

### `industries` — implemented (Core Reference Data step)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name / name_bn | varchar | |
| slug | varchar unique | index |
| description / description_bn | text nullable | |
| status | varchar, one of `active`\|`inactive`, default `active` | index |
| sort_order | unsigned int default 0 | index |
| created_at / updated_at | timestamp | |

Flat — no `parent_id`. Revisit only if a real hierarchy requirement appears.

### `locations` — implemented (Core Reference Data step)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name / name_bn | varchar | e.g. "Dhaka", "Chattogram" |
| slug | varchar unique | index |
| type | varchar, one of `division`\|`district`\|`upazila` | index; plain string, not a DB enum. Fixed 3-level hierarchy enforced in the Form Requests: a division has no parent, a district's parent must be a division, an upazila's parent must be a district |
| parent_id | bigint nullable FK→locations.id, `nullOnDelete` | hierarchy |
| status | varchar, one of `active`\|`inactive`, default `active` | index |
| sort_order | unsigned int default 0 | index |
| created_at / updated_at | timestamp | |

Only a small representative dataset (2 divisions / 4 districts / 8 upazilas) is seeded for local development (`LocationSeeder`) — the full Bangladesh geographic dataset is imported separately, not hardcoded into a migration. Dropped the originally-sketched `city` type: the approved 3-level structure is division → district → upazila only; revisit if a real requirement for city-level data appears.

### `tags`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name / name_bn | varchar | |
| slug | varchar unique | index |
| usage_count | int default 0 | denormalized counter |
| created_at / updated_at | timestamp | |

## 3. Problems — implemented (Phase 4B — Problem Core)

Full rationale in `docs/PROBLEM_DOMAIN_DESIGN.md` — this section reflects the actual implemented schema, which differs from the original Phase-0 sketch below it in exactly the ways that document's "Phase 4B implementation notes" section explains.

### `problems`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK→users.id | submitter |
| raw_submission | text | write-once — set at creation, never modified by AI, admin, or owner edits |
| title / title_bn | varchar nullable | empty until AI/admin structures it |
| slug | varchar nullable unique | generated from the English `title` the first time one exists (`ProblemService::ensureSlug()`); duplicate titles get a `-2`/`-3`/... suffix rather than being rejected, since problem titles are free-form user text, not admin-curated |
| description / description_bn | text nullable | |
| category_id | bigint nullable FK→categories.id, `nullOnDelete` | index |
| industry_id | bigint nullable FK→industries.id, `nullOnDelete` | index |
| location_id | bigint nullable FK→locations.id, `nullOnDelete` | index |
| frequency | varchar nullable, one of `rarely`\|`sometimes`\|`often`\|`daily` | plain string, not a DB enum — see `Problem::FREQUENCIES` |
| severity | varchar nullable, one of `low`\|`medium`\|`high`\|`critical` | plain string — see `Problem::SEVERITIES` |
| current_workaround / current_workaround_bn | text nullable | |
| affected_people_count | int nullable | admin/AI estimate |
| status | varchar, one of `draft`\|`pending_review`\|`published`\|`rejected`\|`archived`, default `draft` | plain string — see `Problem::STATUS_*`; transitions enforced in `ProblemService`, never a generic column write |
| rejection_reason | text nullable | |
| admin_notes | text nullable | internal only, never in any public or owner-facing response |
| reviewed_by | bigint nullable FK→users.id, `nullOnDelete` | admin who last actioned it |
| reviewed_at | timestamp nullable | |
| published_at | timestamp nullable | index |
| deleted_at | timestamp nullable | soft delete — owner-initiated removal of an unpublished draft only |
| created_at / updated_at | timestamp | |

Indexes: `slug` (unique), `status`, `category_id`, `industry_id`, `location_id`, `published_at`, `created_at`, composite (`status`, `published_at`), and a MySQL `FULLTEXT` index on (`title`, `description`) added at creation time (guarded off on the sqlite test database — see the migration).

**Deliberately not in this schema** (all four are additive, non-breaking to add later): `solution_demand_count`/`willing_to_pay_count` — `problem_validations` (§4 below) now exists, but its counts are still served by dynamic aggregation (`COUNT(*) ... GROUP BY signal_type`), not a denormalized column; add these only once that query is a proven bottleneck. `is_featured`/`duplicate_of_id` (no endpoint operationalizes either yet), `opportunity_score` + component scores (needs the AI opportunity pipeline + `settings` weights, unbuilt), `view_count` (reuse `analytics_events` instead, per the original design). `visibility` was never planned — status alone gates visibility.

`slug` is always generated from the English `title` (or admin-curated), never from `title_bn` — this keeps URLs ASCII and SEO-friendly regardless of display language, per FRONTEND_ROUTES.md §1. The same rule applies to `categories.slug`, `industries.slug`, `locations.slug`, `tags.slug`.

### `problem_tag` (pivot) — deferred, not implemented

| Column | Type |
|---|---|
| problem_id | bigint FK→problems.id |
| tag_id | bigint FK→tags.id |

Unique composite (`problem_id`,`tag_id`). Waits on `tags` itself and a real discovery need — see `PROBLEM_DOMAIN_DESIGN.md` §15.

## 4. Community Validation, Evidence, Reports

### `problem_validations` — implemented (Phase 4C)

One row per (problem, user, signal_type) — a user can independently give multiple different signals on the same problem (e.g. `have_problem` + `willing_to_pay` simultaneously), but not duplicate the same one. No status column and no history — a retracted signal is deleted outright. Full rationale in `docs/PROBLEM_VALIDATION_DESIGN.md`.

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | index |
| user_id | bigint FK→users.id | index; no explicit `onDelete`, matching `problem_evidence.user_id`/`problem_reports.user_id` |
| signal_type | varchar, one of `have_problem`\|`need_solution`\|`willing_to_pay` | plain string, not a DB enum — see `ProblemValidation::SIGNAL_TYPES` |
| expected_budget | unsigned integer nullable | whole BDT; meaningful only when `signal_type = willing_to_pay`, and optional even then — the service normalizes it to `null` for the other two signal types rather than rejecting a harmless value |
| created_at / updated_at | timestamp | `updated_at` matters — `PUT` revises `expected_budget` in place |

Unique composite (`problem_id`, `user_id`, `signal_type`) — DB-enforced duplicate prevention, backed by a friendlier pre-check in `ProblemValidationService::create()` (same pattern as `ProblemReportService`). Composite index (`problem_id`, `signal_type`) supports the aggregate `COUNT(*) ... GROUP BY signal_type` query the public/admin summary uses — no denormalized counters, no Redis, no cache (`problems.solution_demand_count`/`willing_to_pay_count` remain deliberately unadded, per §3 above, until dynamic aggregation is a proven bottleneck). Only a `published` problem accepts a validation; a problem's own owner cannot validate it (enforced server-side, `ProblemValidationService::create()`).

### `problem_comments` — implemented (Phase 5.20)

Full design rationale in `docs/COMMENT_DOMAIN_DESIGN.md` — the implemented schema differs from the original sketch below in exactly the two ways that document's design review resolved explicitly (§3/§9 there): plain-string two-state `status` (not three-state `visible|hidden|flagged`), and hard delete (no `deleted_at`).

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | index |
| user_id | bigint FK→users.id | no explicit `onDelete` — matches `problem_evidence.user_id`/`problem_reports.user_id`/`problem_validations.user_id`'s established convention |
| parent_id | bigint nullable FK→problem_comments.id, `cascadeOnDelete` | one level of replies only, enforced in `ProblemCommentService`, not the schema; `cascadeOnDelete` so deleting a top-level comment always removes its replies at the DB level — per the user's confirmed 2026-10-03 decision, recorded in `docs/ROADMAP.md` |
| body | text | max 2000 chars, validated in `StoreProblemCommentRequest`/`UpdateProblemCommentRequest` |
| status | varchar, one of `visible`\|`hidden`, default `visible` | plain string — see `ProblemComment::STATUS_*`; two states only, matching `problem_evidence.status`'s exact shape, not the original sketch's three-state `flagged` addition |
| created_at / updated_at | timestamp | |

**No `deleted_at`** — self-commenting is allowed (no block, unlike `problem_validations`), and deletion is always a hard delete by the comment's own author; admin moderation uses the `visible`/`hidden` toggle above, never a delete.

### `problem_evidence` — implemented (Phase 4B)

Supporting proof attached to a problem — in this phase, submitted by the problem's own owner (`POST /my/problems/{id}/evidence`) or added by an admin during review; not yet open to arbitrary community members (no community engagement/validation loop exists yet).

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | index |
| user_id | bigint FK→users.id | submitter (owner or admin) |
| type | varchar, one of `experience`\|`screenshot`\|`document`\|`link`\|`survey` | plain string — see `ProblemEvidence::TYPES`; broader than the original `image`\|`link`\|`document` sketch, matching `PROBLEM_DOMAIN_DESIGN.md`'s wider evidence-type list |
| file_path | varchar nullable | `screenshot`/`document`, stored on the `public` disk |
| url | varchar nullable | `link` |
| description | text nullable | |
| status | varchar, one of `visible`\|`hidden`, default `visible` | **not in the original design** — added because the approved admin API needed something to toggle; no delete endpoint, same deactivate-instead-of-delete convention as Users/Categories/Industries/Locations |
| created_at / updated_at | timestamp | |

### `problem_reports` — implemented (Phase 4B)

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | index |
| user_id | bigint FK→users.id | reporter |
| reason | varchar, one of `spam`\|`duplicate`\|`offensive`\|`misleading`\|`other` | plain string — see `ProblemReport::REASONS` |
| note | text nullable | |
| status | varchar, one of `open`\|`reviewed`\|`dismissed`, default `open` | index |
| resolved_by | bigint nullable FK→users.id, `nullOnDelete` | |
| resolved_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

Unique composite (`problem_id`, `user_id`) — one report per user per problem (a simple, sufficient duplicate-prevention rule, not a per-reason abuse system). An open report never changes `problems.status`.

## 5. Builders & Solutions

### `problem_builders` — implemented (Phase 4F.1)

Tracks "I'm building this" commitments. A Builder is not a separate entity — it's the existing `User` (no `role=builder`, no profile table, no builder-specific auth) taking an action, exactly the same relationship-row pattern already used for `problem_validations`. Full rationale in `docs/BUILDER_DOMAIN_DESIGN.md`.

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | |
| user_id | bigint FK→users.id | index — supports a future "my commitments" query, same reasoning as `problem_validations.user_id` |
| note | text nullable | optional context, e.g. "building an MVP, will share progress soon" |
| created_at / updated_at | timestamp | |

Unique composite (`problem_id`, `user_id`) — one commitment per user per problem; no third dimension is needed (unlike `problem_validations.signal_type`, there's only one possible signal here). **No status column** — the row's existence is the whole state; a retracted commitment is deleted outright, no history, no soft delete, same discipline already applied to `problem_validations`. Self-building (the problem's own owner committing to build it) is explicitly **allowed**, unlike self-validation — see `BUILDER_DOMAIN_DESIGN.md` §6 for why the two domains differ here.

**Deliberately not added**: any `status`/`started_at`/`retracted_at` column, any builder-score/opportunity/ranking field, a denormalized `problems.builder_count` (dynamic `COUNT(*)` aggregation is used instead, same reasoning as validation counts). **Deferred, not part of this table**: a `builders` profile table (bio/skills/company/portfolio) — remains an Option A/B/C decision for a later phase, per `BUILDER_DOMAIN_DESIGN.md` §14. The `users` table itself is unchanged — no new role value exists.

### `solutions` — schema + backend API implemented (Phase 5.1 + 5.2); frontend/admin UI NOT implemented

Full rationale in `docs/SOLUTION_DOMAIN_DESIGN.md`. **Implemented**: the table below, the `Solution` model, `Problem::solutions(): HasMany` (Phase 5.1); `SolutionService` (create/edit/submit/publish/reject/archive/delete + retrieval), the full CRUD/workflow API, and its routes/requests/resources (Phase 5.2 — see `docs/API_DOCUMENTATION.md` §6). **Not implemented**: any Pinia store/Vue/Nuxt UI, admin UI, AI processing, feedback/validation, search.

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | Problem hasMany Solutions, not many-to-many — same reasoning as `problem_builders`/`problem_validations` |
| user_id | bigint FK→users.id | no cascade, no null-on-delete — same "child-of-user, restrict" convention as `problem_validations.user_id`/`problem_evidence.user_id`; deliberately **not** a foreign key to `problem_builders` — a Solution must survive its owner later retracting an unrelated builder commitment (§6/§8 of the domain design) |
| title, title_bn | string, required | filled directly by the owner at submission — no `raw_submission`/AI-structuring exists for Solution yet, so (unlike `problems.title`) these are not nullable |
| slug | string, unique | generated at creation with a `-2`/`-3` suffix on collision, same free-form-text approach as `ProblemService::ensureSlug()` (not built as a service yet — this phase only guarantees the column and its DB-level uniqueness) |
| description, description_bn | text, required | |
| website_url, demo_url | string, nullable | plain columns, no URL-safety validation at this layer (validation belongs to the future Form Request) |
| status | string, default `draft` | plain string, not a DB enum — see `Solution::STATUS_*`. Vocabulary is `draft`/`pending_review`/`published`/`rejected`/`archived`, matching `problems.status`'s exact vocabulary — no transition logic exists yet |
| published_at | timestamp, nullable | |
| deleted_at | timestamp, nullable (`SoftDeletes`) | matches `problems`' own soft-delete convention — Solution is a comparable, moderatable content entity |
| created_at / updated_at | timestamp | |

Indexes: `problem_id`, `user_id`, `status`, `published_at`, unique `slug`. No composite index yet (no query needs one until a public listing/API exists — added when that phase needs it, not speculatively). **No denormalized counters, no `builder_id`/`problem_builder_id` column, no `validation_count`/`view_count`/score/ranking column.** No `User::solutions()` inverse relation — `User` has zero relations to any child table anywhere in this codebase, and this phase doesn't change that.

## 6. Opportunity Score

Score components stored separately on `problems` for transparency and future re-weighting:

| Column | Type | Notes |
|---|---|---|
| frequency_score | decimal(4,2) nullable | |
| severity_score | decimal(4,2) nullable | |
| demand_score | decimal(4,2) nullable | from solution_demand_count |
| willingness_to_pay_score | decimal(4,2) nullable | from willing_to_pay_count + budget tiers |
| competition_gap_score | decimal(4,2) nullable | AI/admin assessed |
| growth_score | decimal(4,2) nullable | trend-based |

These live on `problems` (not a separate table) since they're 1:1 and always read together with the problem. Weights for combining them into `opportunity_score` live in `settings` (module 22) so they're admin-configurable without a migration.

## 7. AI Processing — implemented (Phase 4B — first real consumer)

`ai_providers`/`ai_jobs`/`ai_logs` were only a design (`AI_ARCHITECTURE.md`) until Phase 4B, which is also where Problem structuring became the first thing that actually writes to them. The schema below is validated, not redesigned, against that original design — plain-string columns replace the Phase-0 sketch's `enum(...)` columns, consistent with every other status/type column in this project (`users.role`/`status`, `categories.status`, etc.).

### `ai_providers`
Admin-managed provider/model configuration. One row exists today (seeded): `driver=stub`, pointing at `StubAiProvider` — a deterministic heuristic, not a real external AI call. No admin CRUD screen/endpoints exist yet for this table (§ API_DOCUMENTATION.md §10.4) — see `PROBLEM_DOMAIN_DESIGN.md` §H/§M for the open decision this leaves.

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar | e.g. "Heuristic Stub" |
| driver | varchar, one of `openai`\|`gemini`\|`claude`\|`stub` | plain string, not a DB enum; maps to an `AiProviderInterface` implementation via `config('ai.drivers')`. `stub` is a Phase 4B addition — see `AiProvider::DRIVER_STUB` |
| model | varchar | e.g. `heuristic-stub-v1` |
| api_key_encrypted | text nullable | encrypted at rest (Laravel `encrypted` cast), never exposed via API |
| is_active | boolean default true | |
| is_default | boolean default false | |
| created_at / updated_at | timestamp | |

### `ai_jobs`
One row per AI processing request against a problem.

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint nullable FK→problems.id, `cascadeOnDelete` | index |
| ai_provider_id | bigint FK→ai_providers.id | |
| request_type | varchar, e.g. `structuring` | plain string — see `AiJob::REQUEST_TYPE_*`. Only `structuring` is produced today; the other request types from `AI_ARCHITECTURE.md` §2 (`category_suggestion`, `duplicate_detection`, ...) are added one constant at a time, with the phase that actually builds each one — see `PROBLEM_DOMAIN_DESIGN.md`'s Phase 4B implementation note 8 |
| status | varchar, one of `queued`\|`processing`\|`completed`\|`failed`, default `queued` | index |
| input_payload | json | `{raw_submission}` for a structuring job |
| output_payload | json nullable | `{suggestions: {...}, confidence: null}` — never written into `problems` directly (hard rule, unchanged) |
| error_message | text nullable | |
| processing_time_ms | int nullable | |
| created_at / updated_at | timestamp | |

### `ai_logs`
Lower-level usage/audit log (can be higher volume than `ai_jobs`; kept separate so job retries don't duplicate audit history).

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| ai_job_id | bigint FK→ai_jobs.id, `cascadeOnDelete` | index |
| provider | varchar | snapshot, not FK — survives provider deletion |
| model | varchar | |
| request_type | varchar | |
| prompt_tokens | int nullable | |
| completion_tokens | int nullable | |
| total_tokens | int nullable | |
| status | varchar, one of `success`\|`error` | plain string — see `AiLog::STATUS_*` |
| error | text nullable | |
| response_metadata | json nullable | non-sensitive metadata only |
| processing_time_ms | int nullable | |
| created_at / updated_at | timestamp | |

Prompts and API keys are **never** stored in a publicly-readable form or exposed through any API response.

## 8. Notifications — implemented (Notifications Foundation + First Trigger phase)

### `notifications`
Laravel's standard notifications table (via `notifiable` morph) — built exactly as this section's own original sketch proposed, no custom table needed:

| Column | Type | Notes |
|---|---|---|
| id | uuid PK | |
| type | varchar | the firing `App\Notifications\*` class's FQCN (Laravel's own convention) — never exposed directly via the API; `NotificationResource` maps it to a stable `event` key from `data` instead |
| notifiable_type / notifiable_id | morph | always `App\Models\User` in this phase |
| data | text (cast to array by `DatabaseNotification`) | `{event, status, problem_id/slug/title/title_bn}` or `{event, status, solution_id/slug/title/title_bn}` — stable keys, never pre-rendered English/Bangla text (see `docs/NOTIFICATIONS_DESIGN.md`) |
| read_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

Fired by `ProblemService`/`SolutionService` directly (`ProblemStatusChanged`/`SolutionStatusChanged`, `database` channel only, not queued) whenever the caller's own Problem/Solution reaches `pending_review`/`published`/`rejected`/`archived` — see `docs/NOTIFICATIONS_DESIGN.md` for the full design.

## 9. Analytics — implemented (Analytics Foundation & Product Analytics phase)

See `docs/ANALYTICS_DESIGN.md` for the full design. Built leaner than this section's own original aspirational sketch below (kept here struck through for history) — `event_type` was never built as a DB `enum` (this project has never used one anywhere, see §10's own identical deviation), and `session_id`/`referrer`/`device`/`country` were dropped: no mechanism anywhere in this codebase populates any of them, and the phase that actually built this table specified a leaner field set instead. No `analytics_daily_stats` table was built either — see below.

### `analytics_events` (append-only) — as actually implemented
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | bigint nullable FK→users.id, `nullOnDelete` | nullable — guest-accessible events (`problem_view`/`solution_view`/`problem_search`/`solution_search`) have no user; every other event already requires auth |
| event_name | varchar | **plain string, not a DB enum** — `App\Models\AnalyticsEvent::EVENT_NAMES` is the code-level source of truth, same convention as every status column in this schema; index |
| entity_type | varchar nullable | `problem`\|`solution` |
| entity_id | bigint nullable | |
| metadata | json nullable | small, event-specific extras only (e.g. `{signal_type: ...}` on a validation/signal event) — never raw search query text, never request bodies |
| occurred_at | timestamp | index |
| created_at / updated_at | timestamp | |

Composite index on `(entity_type, entity_id)` in addition to the two above.

**No `analytics_daily_stats` table, no scheduled rollup job.** The admin `/admin/analytics` dashboard (`docs/ADMIN_MODULES.md` §2a) runs live `COUNT`/`GROUP BY` queries directly against `analytics_events` for the requested date range — same "dynamic aggregation, revisit only if a real load problem is observed" posture this project has applied consistently (`docs/PROBLEM_OPPORTUNITY_DESIGN.md` §12, `Admin\DashboardController`'s own `/dashboard`). This codebase also has no scheduler/cron infrastructure yet (`routes/console.php` only has the default `inspire` command) and `QUEUE_CONNECTION=sync`/no Redis — building a scheduled aggregation job now would be new infrastructure with no current load problem to justify it. Revisit only once event volume is actually measured as a real query-time cost.

## 10. CMS & Settings

`cms_pages`/`faqs` are **implemented** (Phase 5.17), with two deliberate deviations from this section's original sketch — both resolved in favor of this project's own established convention rather than the sketch, per that phase's own instruction:

- `status` is a **plain string column** (`varchar`, code-level constants only), not a DB `enum` — same reasoning as `categories.status`/`users.status` throughout this schema; a DB enum has never been used anywhere else in this project.
- `faqs.is_active` (boolean) became `faqs.status` (plain string, `active`\|`inactive`) — same reasoning, for consistency with every other status-bearing table.

### `cms_pages` (as implemented)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| title / title_bn | varchar | |
| slug | varchar unique | index (from the unique constraint) |
| body / body_bn | longtext | |
| meta_title / meta_description | varchar nullable | SEO |
| status | varchar default `draft` | `draft`\|`published` — plain string, not a DB enum |
| published_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

### `faqs` (as implemented)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| question / question_bn | varchar | |
| answer / answer_bn | text | |
| category | varchar nullable | free-text grouping label only — **not** a foreign key to the Problem-domain `categories` table; an unrelated concept |
| sort_order | unsigned int default 0 | index |
| status | varchar default `active` | `active`\|`inactive` — plain string, not the `is_active` boolean this section originally sketched |
| created_at / updated_at | timestamp | |

### `settings`

**Not implemented.** A distinct, unrelated feature from CMS (opportunity-score weights, feature flags, homepage config) with no current consumer — this section's own sketch bundled it alongside `cms_pages`/`faqs`, but Phase 5.17 built only the CMS tables; `settings` remains exactly as originally sketched below, unbuilt.
Simple key-value store for admin-configurable values (opportunity score weights, feature flags, homepage config).

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| key | varchar unique | index |
| value | json | |
| group | varchar nullable | e.g. `scoring`, `ai`, `general` |
| updated_by | bigint nullable FK→users.id | |
| created_at / updated_at | timestamp | |

## 10a. "Can You Solve This?" — implemented

See `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`. A small curation table pointing at an existing, published `Problem` — not a duplicate content store. `faqs`/`cms_pages` (§10 above) were audited first as a possible fit; neither supports "point at an existing Problem with an optional schedule window," so a new table was justified, following those same two tables' own established conventions (plain string `status`, `sort_order`, no DB enum) rather than inventing new ones.

### `problem_challenges`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| problem_id | bigint FK→problems.id, `cascadeOnDelete` | same FK convention as every other Problem-child table |
| title / title_bn | varchar nullable | optional override only — falls back to the Problem's own `title`/`title_bn` when null, resolved server-side by the public endpoint |
| intro / intro_bn | text nullable | optional override only — falls back to the Problem's own `description`/`description_bn` |
| status | varchar default `inactive` | `active`\|`inactive` — plain string, same convention as `faqs.status`. Defaults to `inactive` (unlike `faqs.status`'s default `active`) since an admin is still mid-curation (picking a Problem, writing an optional override) before this is fit to show publicly — an explicit activation step, matching the task's own "create it, then activate/deactivate it" framing |
| starts_at / ends_at | timestamp nullable | optional schedule window — a null bound is unbounded on that side |
| sort_order | unsigned int default 0 | tie-breaker only if more than one challenge is ever active at once; the public endpoint still only ever returns one |
| created_at / updated_at | timestamp | |

No `title`/`description` duplication beyond the two optional override columns above — the Problem row remains the single source of truth for its own content, category, industry, and location.

## 11. Admin Management

### `admin_audit_logs`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| admin_id | bigint FK→users.id | index |
| action | varchar | e.g. `problem.publish`, `problem.merge` |
| entity_type | varchar | |
| entity_id | bigint | |
| before | json nullable | |
| after | json nullable | |
| ip_address | varchar nullable | |
| created_at | timestamp | index |

## 12. Design Notes

- JSON columns are used only where the data is genuinely flexible/schema-less (`skills`, `social_links`, AI `input_payload`/`output_payload`, `settings.value`, `analytics_events.metadata`). Everything else is relational columns.
- Soft deletes (`deleted_at`) are used on `problems` only — an owner-initiated removal of their own, never-published draft (§4). Every Problem/Solution-child content table, including `problem_comments` (§9/§13 of `docs/COMMENT_DOMAIN_DESIGN.md`), hard-deletes or uses a `status` string instead.
- Denormalized counters (`solution_demand_count`, `willing_to_pay_count`, `tags.usage_count`) are maintained via model observers, not computed on every read, to keep listing queries fast.
