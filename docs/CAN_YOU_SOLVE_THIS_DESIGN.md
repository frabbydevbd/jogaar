# Jogaar Bangladesh — "Can You Solve This?" Design

**Status: IMPLEMENTED.** A curated engagement feature — takes one real, published Jogaar Problem and presents it as a clear challenge ("Can you understand this problem? Can you build a solution for it?"). Built in a single phase, following an explicit audit-first instruction.

## 1. Purpose

Not a ranking system, not a recommendation engine, not gamification. One admin-curated Problem, shown with its real, already-public metrics, linking back to the Problem's own canonical page and reusing the existing builder-commitment flow. `docs/PROBLEM_PULSE_DESIGN.md` §6 explicitly named "Can You Solve This?"/"Weekly Challenge" as a separate, not-yet-built feature — this is that feature (not Weekly Challenge, which is a distinct, separately-scoped feature with its own cadence/design, out of scope here).

## 2. Audit (performed before any code was written)

- **Problem model/lifecycle**: `Problem::STATUS_PUBLISHED` is the only public-visibility gate anywhere in this codebase (`scopePublished()`); every public Problem-reading endpoint already filters on it.
- **Validations/builders/solutions**: `ProblemValidationService::summary()`, `ProblemBuilderService::listPublic()`/`isBuilding()`, `SolutionService::publishedCountForProblem()` already exist and are already the exact dynamic-attribute-attachment pattern `ProblemController::show()` uses to build its own detail response (`validation_summary`, `builder_count`/`builders`/`am_building`, `solution_count`) — reused here verbatim, not reimplemented.
- **Analytics**: `analytics_events` (built in the prior Analytics phase) already exists with a fixed `EVENT_NAMES` vocabulary and an `AnalyticsService::record()` single write path — reused by adding one new event, not a new mechanism.
- **Admin CRUD patterns**: `FaqService`/`Admin\FaqController` (list/store/show/update/updateStatus, paginated, status toggle, no delete) is the closest existing precedent for "a small, admin-curated, sort_order'd content list with an active/inactive toggle" — mirrored exactly. The "pick a Problem by id" convention already exists too (`ProblemModerationPanel.vue`'s merge-into-duplicate feature: a plain numeric id input, "no search/autocomplete picker in v1") — mirrored exactly rather than building a new search-picker component.
- **Homepage/content management**: `cms_pages`/`faqs` were audited first as a possible fit for the new curation data — neither supports "point at an existing Problem row with an optional schedule window," so a new table was justified (not blindly created; the fit-check happened first, per the task's own explicit instruction).
- **Public problem cards/detail, Pinia stores, universal API**: `ProblemCard.vue`, `BuilderCommitment.vue`, `usePulseStore`/`pages/problem-pulse.vue` (the closest existing "single curated snapshot, not a list" precedent) were all read in full before writing any new frontend code.

## 3. Data Model Decision

**A new, small table: `problem_challenges`.** Not `cms_pages` (draft/published lifecycle, no Problem reference, no schedule window), not `faqs` (no Problem reference), not a new field on `problems` itself (this is curation metadata about *whether/how* a Problem is being spotlighted, not a property of the Problem). See `docs/DATABASE_DESIGN.md` §10a for the full column table. Points at an existing Problem via `problem_id` (FK, `cascadeOnDelete`) — `title`/`title_bn`/`intro`/`intro_bn` are optional **overrides only**, resolved server-side to the Problem's own `title`/`description` when null; the Problem row remains the single source of truth for its own content, category, industry, and location (never duplicated).

## 4. Admin Curation

`Admin\ProblemChallengeController` mirrors `Admin\FaqController` exactly — `index`/`store`/`show`/`update`/`updateStatus`, paginated, no delete. `StoreProblemChallengeRequest`/`UpdateProblemChallengeRequest` validate `problem_id` via `Rule::exists('problems', 'id')->where('status', Problem::STATUS_PUBLISHED)` — a non-published or nonexistent Problem is a clean `422` on `problem_id`, never a silently-created broken challenge. `ends_at` must be `after:starts_at` when both are given. Defaults to `status = inactive` (not `active`, unlike `faqs`) — an explicit activation step, since creating a challenge (picking a Problem, optionally writing a custom title/intro) is naturally a draft-then-publish workflow, not an instant-live one. `sort_order` exists for the (currently unused-in-the-public-UI) case of more than one active challenge — the public endpoint still only ever surfaces one, tie-broken by `sort_order` then recency.

**If the selected Problem becomes unpublished/archived after being selected**: the admin write-time check alone would miss this. `ProblemChallengeService::findPublicCurrent()` re-checks `whereHas('problem', fn ($q) => $q->published())` on every public read — covered explicitly by `CanYouSolveThisTest::test_challenge_is_not_public_once_its_problem_is_archived()`.

## 5. Public API

`GET /api/v1/can-you-solve-this` — chosen over `/api/v1/challenges/current` as the literal, user-facing-title-matching name, same naming style as `/api/v1/problem-pulse`. A single curated snapshot, not a list (mirrors `ProblemPulseController` exactly) — no pagination, no filters, `data: null` when no challenge is currently active/scheduled/published (a normal empty state, not a `404`). See `docs/API_DOCUMENTATION.md` §7 for the full response shape. `title`/`title_bn`/`intro`/`intro_bn` are already resolved (override-or-fallback) server-side — the frontend never duplicates that logic. `problem` is a full `ProblemResource` with the exact same detail-only fields `ProblemController::show()` attaches for its own page, so every metric (validation counts, builder count + am_building, solution count, category/industry/location) just comes along for free.

## 6. Public Experience

- **`/can-you-solve-this`** (`frontend/app/pages/can-you-solve-this.vue`) — SSR-fetched, error/empty/populated states (no dedicated loading spinner needed — SSR-awaited, same as `/problem-pulse`), SEO meta that reflects the current challenge's own resolved title/intro when one exists.
- **Homepage section** (`frontend/app/pages/index.vue`, between "How It Works" and "This Week on Jogaar") — renders only `v-if` a challenge is currently active; not a redesign, a single new section using the same card.
- **`ChallengeCard.vue`** (`frontend/app/modules/can-you-solve-this/components/`) — the one component used both on the dedicated page and the homepage section (no duplicated markup). Shows: eyebrow, resolved title/intro, category/location chips, the five real metrics (have_problem/need_solution/willing_to_pay/builder_count/solution_count — all always shown, since 0 is a semantically real count here, never omitted), a "View Problem" link to the Problem's own canonical `/problems/{slug}` page, and **`BuilderCommitment.vue` embedded as-is** — the exact same component already used on the Problem detail page, calling the exact same `problemsStore.commitToBuild()`/`retractBuildCommitment()` actions against the exact same `POST`/`DELETE /problems/{id}/builders` endpoints. No second builder system was created; this was a direct, zero-new-code reuse once the API response carried the same `builder_count`/`builders`/`am_building` shape the component already expects.
- **`useCanYouSolveThisStore`** (`frontend/app/modules/can-you-solve-this/stores/`) — one `fetchCurrent()` action, same `loading`/`errors` convention as every other store.

## 7. Copy / Language

`can_you_solve.*` i18n namespace, both `en.json`/`bn.json` — stable keys, no hardcoded text in components. Bangla title uses the task's own suggested wording ("আপনি কি এই সমস্যার সমাধান করতে পারবেন?"). No exaggerated marketing language — labels are plain counts ("X people have this problem"), matching the existing Problem Pulse/validation-button tone.

## 8. Data Presentation

Only real, already-computed metrics: `validation_summary` (have_problem/need_solution/willing_to_pay), `builder_count`, `solution_count` — all always shown (never omitted), since each is a real integer that's always well-defined (zero is a correct, meaningful count, not "unavailable"). No invented market-size/revenue/difficulty/success-probability/demand score — none of those fields exist anywhere in the response.

## 9. Analytics

One new event, `can_you_solve_viewed` (`AnalyticsEvent::CAN_YOU_SOLVE_VIEWED`), recorded by `CanYouSolveThisController::show()` only when a current challenge actually exists to view (not on the empty state). Everything downstream reuses existing, already-approved events with zero new wiring: clicking "View Problem" navigates to `/problems/{slug}`, which already fires `problem_view` (`ProblemController::show()`); committing to build already fires `builder_commitment_created`/`builder_commitment_retracted` (`ProblemBuilderService`). No new event was added for either of those, and no UI-click/hover/render tracking was added anywhere.

## 10. SEO

`useSeoMeta` (title/description/OG title/OG description, reflecting the current challenge's resolved title/intro when one exists, a generic fallback otherwise) + a self-referencing canonical via `useHead` — same pattern as `pages/problem-pulse.vue`/`pages/problems/index.vue`. No SEO package added.

## 11. Tests

- `tests/Feature/ProblemChallenge/CanYouSolveThisTest.php` (14 tests): empty state, inactive/future-scheduled/past-schedule/active-in-window visibility, the Problem-becomes-archived-after-selection re-check, title/intro override vs. fallback resolution, real metric correctness, no private-field leak, the reused builder-commitment flow (commit via the existing endpoint, confirm it reflects in this endpoint's own response), the new analytics event (recorded only when a challenge exists).
- `tests/Feature/Admin/ProblemChallengeAdminTest.php` (12 tests): guest/non-admin rejection, create/update/status-toggle, published-only `problem_id` validation (and the nonexistent-id case), `ends_at`-after-`starts_at` validation, status-filtered listing, 404 on a missing challenge.
- Full backend suite, Pint, frontend build, admin build — all green (see the Final Report for exact counts).

## 12. Explicitly NOT Implemented

Per the task's own strict scope: opportunity score, problem score, trending score, AI recommendation, automatic winner selection, leaderboard, voting competition, likes/reactions, Weekly Challenge (a separate feature — observed to already exist as a concurrent, independent effort in this codebase under `weekly_challenges`/`WeeklyChallengeController`, not touched or depended on by this feature), Social Cards, gamification of any kind.
