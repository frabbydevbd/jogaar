# Jogaar Bangladesh — Weekly Challenge Design

## Status

**Built.** A public, read-only "this week's featured problem" surface — `GET /api/v1/weekly-challenge` (backend), `/weekly-challenge` (frontend page), plus a homepage section that only renders when a challenge is currently active. Admin curation (`/api/v1/admin/weekly-challenges*`, admin panel's "Weekly Challenges" module) lets an admin pick an existing **published** Problem and feature it for an explicit week.

**Weekly Challenge is not a contest.** There is no submission system, no voting, no leaderboard, no prize, no winner selection, and no AI-generated challenge text. The entire feature is: pick a real problem, say which week it's featured, let people discover it, validate it, commit to building it, or look at existing solutions — using the Problem/Validation/Builder/Solution flows that already exist, not new ones.

## 1. Relationship to "Can You Solve This?"

**A second, concurrent task built a near-identical feature ("Can You Solve This?" — `problem_challenges` table, `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`) in the same codebase at the same time this was built.** Both features: pick a published Problem, let an admin set an optional custom title/description, toggle a status, expose a single "current" public snapshot reusing `ProblemValidationService::summary()`/`ProblemBuilderService::listPublic()`/`SolutionService::publishedCountForProblem()`, and render a homepage card. This was flagged to the user mid-implementation; the explicit decision was to keep them as two separate features rather than merge one into the other or stop work, so the overlap below is known and intentional, not an oversight.

The one real product difference: **Weekly Challenge has an explicit weekly cadence with enforced non-overlap** (`week_start`/`week_end`, §3 below — at most one *active* challenge may ever cover a given day), where "Can You Solve This?" has an optional, unenforced `starts_at`/`ends_at` schedule with a `sort_order` tiebreak instead of a hard uniqueness rule. Everything else is deliberately parallel structure, not shared code — the two features do not call into each other, and merging them was explicitly declined for this phase.

## 2. Data Model

**New table: `weekly_challenges`.** No existing content model could support this without a real stretch: `cms_pages`/`faqs` have no Problem relationship at all, and reusing `problem_challenges` was the explicit alternative considered and declined per §1.

Schema (`database/migrations/2026_10_05_120000_create_weekly_challenges_table.php`):

| Column | Type | Notes |
|---|---|---|
| `problem_id` | `foreignId`, **NOT NULL** | See the deviation note below. |
| `title` / `title_bn` | `string` | Required — this is the challenge's own framing, not copied from the Problem. |
| `description` / `description_bn` | `text`, nullable | |
| `week_start` / `week_end` | `date` | No time component — see §3. |
| `status` | `string`, default `draft` | `draft` \| `active` \| `archived` — plain string, never a DB enum, matching this project's universal convention. |
| `sort_order` | `unsignedInteger`, default 0 | Kept for parity with every other admin content list in this project (Faq, CmsPage, ProblemChallenge); not currently load-bearing since §3's overlap rule already makes "current" unambiguous. |
| `created_by` | `foreignId`, nullable | Which admin created it — informational only, never shown publicly. |

**Deliberate deviation from the task's own suggested schema**: `problem_id` is declared **nullable** in the task brief, but implemented here as **NOT NULL**. The entire feature's value proposition ("this week's challenge is based on a real problem," §7) and every field the public API returns (problem summary, validation counts, builder count, solution count) depend on a real Problem existing. A challenge row with no problem would be a broken, unrenderable state, not a valid one — so the schema doesn't allow it. This is the same kind of documented, justified departure from an original sketch as `analytics_events` turning out leaner than `DATABASE_DESIGN.md`'s original proposal, or `problem_challenges.status` defaulting to `inactive` instead of `faqs.status`'s `active` default.

The challenge **points at** an existing Problem (`belongsTo`) and copies nothing from it — `title`/`description` here are the challenge's own curated framing, which may differ from the Problem's own `title`/`description` (e.g., a punchier framing for the week), while the public API still returns the Problem's real slug/category/industry/location alongside it.

## 3. Week Identity & Overlap Prevention

**Explicit `week_start`/`week_end` date columns**, not an arbitrary title or an implicit "this week" calculation — a title like "Week of Oct 6" is prose, not a queryable identity.

**Timezone**: the application's existing single timezone, `UTC` (`config/app.php`'s `'timezone' => 'UTC'`, unchanged — no new timezone framework introduced). `week_start`/`week_end` are plain `date` columns (no time-of-day component), compared against `Carbon::today()` in UTC. This sidesteps the one real timezone ambiguity a `datetime` column would have (what counts as "today" right at a day boundary) without needing a timezone library or per-user timezone preference, neither of which exists anywhere else in this codebase.

**At most one *active* challenge may ever cover a given day.** `WeeklyChallengeService::assertNoOverlap()` runs before any create/update/status-change that would result in an `active` row: it rejects the operation (`ValidationException`, the same "illegal transition" pattern used throughout this codebase) if another `active` challenge's `[week_start, week_end]` range intersects the new one's. `draft`/`archived` challenges are never checked — only two `active` challenges can conflict, since only `active` rows are ever candidates for "the current one." This makes `WeeklyChallenge::scopeCurrent()` (`active()` + `week_start <= today <= week_end`) unambiguous: it can only ever match one row at a time in correct operation; `orderByDesc('week_start')` on the public query is a defensive tie-breaker, never a real ranking.

## 4. Admin

Mirrors `Admin\FaqController`'s exact CRUD + status-toggle shape — no delete route; `archived` is the "removed" state, same as every other admin content model (`Faq`, `CmsPage`) in this project.

| Method | Endpoint | Notes |
|---|---|---|
| GET | `/api/v1/admin/weekly-challenges` | Paginated, filterable by `status`/`search` (title/title_bn). |
| POST | `/api/v1/admin/weekly-challenges` | Create. |
| GET | `/api/v1/admin/weekly-challenges/{id}` | |
| PUT | `/api/v1/admin/weekly-challenges/{id}` | Full update. |
| PUT | `/api/v1/admin/weekly-challenges/{id}/status` | `draft`/`active`/`archived` only. |

Validation (`StoreWeeklyChallengeRequest`/`UpdateWeeklyChallengeRequest` for shape; `WeeklyChallengeService` for the two business rules that need a DB lookup):

- `problem_id` must reference an **existing, published** Problem (`exists:problems,id` in the FormRequest; the stronger "must be published" check — same "not found over forbidden" anti-enumeration posture the rest of the codebase uses — lives in the Service, since it needs a scoped query, not a plain column check).
- `week_end` must be `after:week_start`.
- No overlapping `active` challenge (§3), checked on create, on update (when the resulting status is/stays `active`), and on the status-toggle endpoint specifically (activating a previously-`draft` challenge is exactly the moment this needs re-checking).

Authorization: the existing `auth:sanctum` + `admin` (`EnsureUserIsAdmin`) middleware already applied to the whole `/api/v1/admin/*` group — no new authorization logic.

Admin panel (`admin/src/modules/weekly-challenges/`): `weeklyChallenges.js` store, `WeeklyChallengesList.vue`, `WeeklyChallengeForm.vue` — mirror `modules/problem-challenges/`'s exact shape, including the plain numeric "Problem ID" input (no search-assisted picker — consistent with the existing `problem-challenges` module's own choice not to over-build this).

## 5. Public API

`GET /api/v1/weekly-challenge` — no auth required, no filters/pagination (a single current snapshot, not a list, matching `ProblemPulseController`'s and `CanYouSolveThisController`'s shape). No separate `GET /api/v1/weekly-challenges` (plural) public endpoint was built — the task's own instruction was to prefer only the current challenge for v1 and not add historical browsing unless genuinely useful; nothing in this phase needs it.

```jsonc
{
  "success": true,
  "message": "OK",
  "data": {
    "id": 2,
    "title": "Affordable bookkeeping for small businesses",
    "title_bn": "...",
    "description": "How can we make affordable bookkeeping easier for small businesses in Bangladesh?",
    "description_bn": "...",
    "week_start": "2026-10-04",
    "week_end": "2026-10-10",
    "status": "active",
    "sort_order": 0,
    "problem": {
      "id": 1, "slug": "...", "title": "...", "title_bn": "...",
      "category": { "id": 2, "name": "...", "name_bn": "..." },
      "industry": { "id": 2, "name": "...", "name_bn": "..." },
      "location": { "id": 5, "name": "...", "name_bn": "..." },
      "builder_count": 2,
      "builders": [{ "id": 11, "name": "..." }],
      "am_building": false
    },
    "validation_summary": { "have_problem": 0, "need_solution": 1, "willing_to_pay": 1 },
    "builder_count": 2,
    "solution_count": 0,
    "created_at": "...",
    "updated_at": "..."
  }
}
```

`data` is `null` (with `success: true`) when no challenge is currently active — a normal empty state, not a 404 or an error, same convention as `ProblemPulseController`/`CanYouSolveThisController`.

The embedded `problem` also carries `builder_count`/`builders`/`am_building` — not because this is a second copy of `ProblemResource`, but specifically so the frontend's `WeeklyChallengeCard.vue` can reuse the existing `BuilderCommitment.vue` component (the same "I'm Building This" toggle used on the Problem detail page and "Can You Solve This?") unmodified against this embedded object, rather than building a second builder-commitment UI.

### Bug avoided (not a new one — the same one already fixed for Problem Pulse)

`WeeklyChallengeResource`'s embedded `problem.builders` field uses `array_key_exists('builders', $this->problem->getAttributes())`, not a plain `isset()` — `Problem` has its own `builders()` `HasMany` relation, and a plain `isset()` would silently lazy-load it and leak the raw relation (private `note`, `user_id`) the moment this resource is ever rendered without that attribute explicitly attached. This is the exact bug class already found and fixed in `ProblemResource` while building Problem Pulse (see `docs/PROBLEM_PULSE_DESIGN.md` §4) — applied here proactively, not discovered the same way twice.

## 6. Frontend

- **`/weekly-challenge`** (`frontend/app/pages/weekly-challenge.vue`) — SSR-fetched, single-item page: the challenge card, or `EmptyState` with the task's own specified empty-state copy ("No weekly challenge is active right now." / "এই মুহূর্তে কোনো সাপ্তাহিক চ্যালেঞ্জ চলছে না।") when `data` is `null`. Mirrors `pages/can-you-solve-this.vue` exactly.
- **`WeeklyChallengeCard.vue`** (`frontend/app/modules/weekly-challenge/components/`) — eyebrow ("🏆 Weekly Challenge") + the week's date range, title, description, a trust line ("Based on a real problem submitted to Jogaar," §7), five real metrics (have_problem/need_solution/willing_to_pay/builder/solution counts — no fake urgency, no countdown timer, no invented numbers), an "Explore Problem" link to `/problems/{slug}`, and the reused `BuilderCommitment.vue` for "I'm Building This." Mirrors `ChallengeCard.vue`'s structure closely (see §1).
- **Homepage section** (`frontend/app/pages/index.vue`, between the "Can You Solve This?" section and "This Week on Jogaar") — `v-if="weeklyChallengeStore.current"`, so the section is **omitted entirely** (not a broken/empty placeholder) when nothing is active, per the task's own instruction.
- **`useWeeklyChallengeStore`** (`frontend/app/modules/weekly-challenge/stores/weeklyChallenge.js`) — one `fetchCurrent()` action, same `loading`/`errors`/`fetched` shape as `usePulseStore`/`useCanYouSolveThisStore`.
- No shared date-formatting helper exists in this codebase (confirmed during the Problem Pulse work) — `WeeklyChallengeCard.vue`'s `formatDate()` is the same duplicated inline `toLocaleDateString()` snippet already used in `SolutionCard.vue`/`ChallengeCard.vue`'s siblings, not a new shared composable.

## 7. "Based on a real problem" — trust, not invention

The card always shows the line **"Based on a real problem submitted to Jogaar"** directly beneath the title/description, before the metrics. This is a direct, literal implementation of the task's own instruction: Jogaar curates which already-submitted problem gets featured for the week; it does not write or invent the problem. Nothing on the card implies otherwise.

## 8. Analytics

Reuses the existing `analytics_events` infrastructure (`AnalyticsService`, built for Problem Pulse/"Can You Solve This?"/earlier phases) — no new tracking architecture. One new event constant: `AnalyticsEvent::WEEKLY_CHALLENGE_VIEWED` (`weekly_challenge_viewed`), recorded once per `GET /api/v1/weekly-challenge` request that finds an active challenge (`WeeklyChallengeController::show()`). Every downstream action — viewing the Problem page, validating it, committing to build, viewing a Solution — already fires its own existing event (`problem_view`, `problem_validation_created`, `builder_commitment_created`, `solution_view`) once the visitor clicks through; none of those are duplicated here.

## 9. Empty State

- **Page** (`/weekly-challenge`): `EmptyState` component with the task's exact specified copy, in both locales (§6).
- **Homepage**: the section is omitted entirely via `v-if`, not rendered empty — matching the existing "Can You Solve This?" homepage section's own convention, which this phase follows rather than reinvents.

## 10. SEO

`useSeoMeta` (title + description + OG title/description, falling back to generic copy when no challenge is current) + a self-referencing canonical via `useHead` — the same pattern used by every other dedicated page in this app (`pages/problem-pulse.vue`, `pages/can-you-solve-this.vue`, `pages/problems/index.vue`). No new SEO package.

## 11. Tests

`backend/tests/Feature/WeeklyChallenge/WeeklyChallengeTest.php` — 16 tests: current active challenge returned correctly; `data: null` (not an error) when nothing is active; draft/archived challenges excluded; an active challenge outside its own week range excluded; a challenge whose Problem is no longer published excluded (re-checked at read time, not just at creation); an unpublished Problem rejected at creation (`422`); `week_end` before `week_start` rejected; overlapping active challenges rejected; non-overlapping active challenges allowed; draft challenges correctly excluded from the overlap check; activating via the status endpoint re-checked for overlap; non-admin/guest blocked from admin routes (`403`/`401`); full admin create→update→activate flow; correct validation/builder/solution counts on the public endpoint; and no private-field leakage (`created_by`, the Problem's `raw_submission`/`status`, builder `note`s via the `problem.builders` collision-safety check from §5).

## 12. Explicitly NOT Included

Per the task's own strict scope: no solution-submission system, no contest ranking, no voting, no leaderboard, no rewards/prizes, no winner selection, no AI-generated challenge text, no social-card image generation, no gamification, and no new notification type (the existing per-Problem/per-Solution notifications are unaffected and unused by this feature).
