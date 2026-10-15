# Jogaar Bangladesh — Problem Pulse Design

## Status

**Built.** A public, read-only "what's happening on Jogaar right now" snapshot — `GET /api/v1/problem-pulse` (backend) and `/problem-pulse` (frontend), plus a compact "This Week on Jogaar" summary section on the homepage. No new table, no denormalized counters, no persisted snapshot — every number is a live query at request time, the same posture `DashboardService` already established for the admin dashboard.

**Problem Pulse is observational. It does not rank problems.** Every section is ordered by recency of activity (most recent first), never by a score, count, or popularity metric. The API exposes plain activity counts (`recent_validation_count`, `recent_builder_count`) for display, but nothing is ever labeled or treated as a "score," "trending," or "opportunity" value — see `PROBLEM_OPPORTUNITY_DESIGN.md` §6/§12 for why this project has already rejected that direction once.

## 1. Purpose

Answer "what's happening on Jogaar right now?" with real, recent activity across the four things that already exist: new problems, validation activity, builder commitments, and published solutions. This is a discovery/trust surface, not a ranking or recommendation feature.

## 2. Data Sources

No new tables. Problem Pulse reads directly from the existing domain tables, exactly as every other public endpoint does:

- **New Problems** — `problems` where `status = published` and `published_at` is within the period, newest first.
- **Recently Validated** — `problem_validations` rows created within the period, grouped by `problem_id`, joined back to **published-only** `problems`. Ordered by the most recent validation's `created_at` (recency), not by count. Each item carries `recent_validation_count` — the number of validation signals on that problem *within the period*, not an all-time total and not a score.
- **Builders Working** — same pattern as above, over `problem_builders` instead, carrying `recent_builder_count`.
- **Recently Published Solutions** — `solutions` where `status = published` and `published_at` is within the period, newest first, with its related (published) `problem` attached.

A validation or builder-commitment row on a problem that is no longer published (e.g. archived mid-window) never surfaces that problem — matching the "not found over forbidden" anti-enumeration discipline used everywhere else in this codebase.

## 3. Time Window

**A rolling 7-day window ending now** (`now()->subDays(7)` to `now()`), labeled `"This Week"` in the API response. This is a window, not a calendar week (not Monday–Sunday) — chosen because it's the one unambiguous definition that needs no timezone/locale-dependent "start of week" decision.

No period/date-range helper existed anywhere in the codebase before this feature (confirmed by audit) — `ProblemPulseService::getPulse()` computes the window inline as the smallest implementation necessary, rather than introducing a new shared date-helper class for a single consumer. If a second feature later needs the same "last N days" boundary, that's the trigger to extract it, not now.

## 4. Public API

`GET /api/v1/problem-pulse` — no auth required, no filters/pagination (it's a single snapshot, not a list).

```jsonc
{
  "success": true,
  "message": "OK",
  "data": {
    "summary": {
      "new_problems": 25,
      "new_validations": 94,
      "new_builders": 19,
      "new_solutions": 15
    },
    "sections": {
      "new_problems": [ /* ProblemResource[], published only */ ],
      "recently_validated": [ /* ProblemResource[] + recent_validation_count */ ],
      "builders_working": [ /* ProblemResource[] + recent_builder_count */ ],
      "recent_solutions": [ /* SolutionResource[], published only, with nested problem */ ]
    },
    "period": {
      "label": "This Week",
      "from": "2026-09-28T08:53:07+00:00",
      "to": "2026-10-05T08:53:07+00:00"
    }
  }
}
```

- `summary.new_builders` counts **distinct builders** (users) who committed in the period, not raw commitment rows — mirrors `DashboardService::summary()`'s all-time `unique_builders`.
- Each section is capped at 9 items (`ProblemPulseService::SECTION_LIMIT`) — a fixed display size, not a paginated list.
- `ProblemResource` gained two new, detail-only-style optional fields: `recent_validation_count` and `recent_builder_count`, attached only by `ProblemPulseService`'s sections and never present on the plain `/problems` list or detail response — the same "attached by the caller, gated by `isset()`" discipline `validation_summary`/`builder_count` already use.

### Bug fixed while building this

Auditing `ProblemResource` for leaks (Step 10's "no private fields leak" requirement) surfaced a **pre-existing bug**, unrelated to Problem Pulse itself: the `builders` and `solutions` fields used a plain `isset($this->builders)` / `isset($this->solutions)` check, but those names collide with `Problem`'s own `builders()`/`solutions()` `HasMany` relations. A plain `isset()` on a model silently **lazy-loads the relation** and returns `true`, which meant every row of the public, paginated `GET /problems` list was leaking the full `problem_builders` rows (including the private `note` field and `user_id`) and full `Solution` rows (including `status`, `deleted_at`, `user_id`) — fields that are explicitly meant to be detail-only and privacy-screened. This is the exact bug class the project had already found and fixed once for `SolutionResource::feedback` (see that file's own comment), just not replicated here. Fixed the same way: `array_key_exists('builders', $this->resource->getAttributes())`, which reads only explicitly-set attributes and never falls through to a relation. Covered by `ProblemPulseTest::test_no_private_fields_leak_in_any_section()` and manually verified against the live `/problems` endpoint.

## 5. Frontend

- **`/problem-pulse`** (`frontend/app/pages/problem-pulse.vue`) — the full page: a period pill + heading, a 4-tile stat row, then four sections (New Problems, Recently Validated, Builders Working on Problems, Recently Published Solutions), each using the existing `ProblemCard`/`SolutionCard` components — no new, visually-inconsistent card system. `ProblemCard` gained one new optional `badge` prop (a plain string, e.g. "12 validations this week") so Problem Pulse's extra context fits the existing card rather than forking it.
- **Homepage section** ("This Week on Jogaar", `frontend/app/pages/index.vue`, between "How It Works" and "Latest Problems") — the 4-tile stat row only, plus a "View Problem Pulse" link to the full page. Deliberately not a homepage redesign.
- **`usePulseStore`** (`frontend/app/modules/pulse/stores/pulse.js`) — one `fetchPulse()` action, following the exact same `loading`/`errors` object convention as every other store in this app.
- Loading/empty/error states follow the existing list-page convention exactly: an error message, `EmptyState` per section if a section has no items, otherwise the grid — no new spinner/skeleton component (none exists anywhere in this codebase).
- SEO: `useSeoMeta` (title + description + OG title/description) and a self-referencing canonical via `useHead`, same pattern as `pages/problems/index.vue`/`pages/builders/index.vue`.

## 6. Explicitly NOT Included

Per the task's own strict scope, none of the following were implemented:

- Any score, ranking, "trending," "top," "best," or "most valuable" framing — sections are ordered by recency only.
- A recommendation or personalization engine.
- Gamification, leaderboards, likes/reactions, follower systems.
- Comments inside the Pulse page (Comments already exist on the Problem detail page — see `COMMENT_DOMAIN_DESIGN.md`).
- Social image/card generation (structure is share-ready — stable `/problems/{slug}`, `/solutions/{slug}`, `/problem-pulse` URLs — but no image generation exists).
- Infinite scroll, pagination, or any new analytics table/event-tracking infrastructure — this feature reads existing tables only.
- "Can You Solve This?" / "Weekly Challenge" — a separate, not-yet-built feature, explicitly out of scope here.

## 7. Tests

`backend/tests/Feature/Problem/ProblemPulseTest.php` — 10 tests covering: successful response shape, published-only filtering for problems and solutions, date-window correctness, summary count correctness, `recently_validated`/`builders_working` section correctness (including their count fields and published-only exclusion), related-problem info on recent solutions, the no-private-field-leak check (including the bug described in §4), and the fixed per-section limit.
