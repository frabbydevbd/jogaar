# Jogaar Bangladesh — Problem Validation & Community Signals Design

**Status: implemented (Phase 4C).** This document was the design implemented against; the actual implementation matches it closely — see the Phase 4C final report for the handful of small, explicitly-decided refinements (e.g. `expected_budget` normalized rather than rejected for non-`willing_to_pay` signals; a viewer-relative `is_own_problem` field added to `ProblemResource` so the frontend can hide the buttons on a user's own problem without exposing submitter identity). It was originally written after re-reading the actual implemented Phase 4B schema (`problems`, `problem_evidence`, `problem_reports`, `ai_jobs`/`ai_logs`) and follows the same conventions established there: plain-string type/status columns (never DB enums), one Service per module, Controller→Request→Service→Model→Resource, no history/event-sourcing without a proven need.

## 1. Domain Overview

A published Problem currently carries only what its submitter and an admin put into it. This module adds the other half of "Problem Validation" from the product lifecycle diagram (`PROJECT_ARCHITECTURE.md` §1: "... → Community Validation → Problem Intelligence → ..."): independent third parties signaling that a problem is real, matters to them, and (optionally) that they'd pay for a fix.

Three signals, deliberately kept separate and independent:

1. **`have_problem`** — "I have this problem too." The base demand signal.
2. **`need_solution`** — "I need a solution." A slightly stronger signal — not just "this happens to me" but "I'm actively looking for a fix."
3. **`willing_to_pay`** — "I would pay for a solution." The strongest signal, optionally carrying an expected budget.

A user may give any combination of these on the same problem (§4), may retract or change any one independently, and none of it is visible to the public as individual records — only as aggregate counts (§7, §12).

## 2. Signal Definitions

| Signal | Meaning | Extra data |
|---|---|---|
| `have_problem` | The validator personally experiences this problem. | none |
| `need_solution` | The validator wants this problem solved (not just experienced, but actively wanted-fixed). | none |
| `willing_to_pay` | The validator would pay for a solution. | `expected_budget` (optional, §6) |

Plain string column (`signal_type`), not a DB enum — the exact convention already used for `problems.status`, `problem_evidence.type`, `problem_reports.reason`. A future 4th signal is a code change (a new constant + an allowed-values array), never a migration.

## 3. Database Design

### `problem_validations`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `problem_id` | bigint FK→problems.id, `cascadeOnDelete` | index |
| `user_id` | bigint FK→users.id | index; no explicit `onDelete` — matches `problem_evidence.user_id`/`problem_reports.user_id`'s existing convention (default restrict; user rows aren't deleted in this system, only deactivated) |
| `signal_type` | varchar, one of `have_problem`\|`need_solution`\|`willing_to_pay` | plain string — see `ProblemValidation::SIGNAL_TYPES` |
| `expected_budget` | unsigned integer, nullable | BDT, whole-Taka amount; meaningful only when `signal_type = willing_to_pay` (§6) |
| `created_at` / `updated_at` | timestamp | `updated_at` matters here — a user can revise `expected_budget` without deleting and recreating the row |

**No `status` column.** A signal that no longer applies is deleted outright (§5) — there is no product requirement to preserve a trace of a retracted signal, so a soft-delete/status flag would be complexity with no consumer. This directly follows the instruction to prefer removal/update over a status column when nothing needs the history.

**Indexes:**
- Unique composite (`problem_id`, `user_id`, `signal_type`) — see §4.
- Composite (`problem_id`, `signal_type`) — the exact shape the aggregation query (§10) filters and groups by; this index makes `COUNT(*) ... WHERE problem_id = ? GROUP BY signal_type` effectively free.
- `user_id` — supports a future "my validations" query (§14) without a table scan.

**Foreign keys:** `problem_id` cascades on delete (a validation row is meaningless without its problem, and problems are the parent in every other Phase 4B child table too — `problem_evidence`, `problem_reports` — for consistency). `user_id` does not cascade — no code path in this system hard-deletes a `User` row today (deactivation, not deletion, per `DATABASE_DESIGN.md` §12); if that ever changes, the FK behavior is revisited then, not speculated about now.

**Nullability:** every column is required except `expected_budget`, which is optional even for `willing_to_pay` (§6).

## 4. Uniqueness Rule

**`(problem_id, user_id, signal_type)`**, not `(problem_id, user_id)`.

The three signals are independent facts a user can assert about the same problem, not mutually exclusive states — the same reasoning the original design already applied to this table (`PROBLEM_DOMAIN_DESIGN.md` §4), reconfirmed here against the actual Phase 4B implementation. **Yes, a user can simultaneously say "I have this problem" and "I would pay for a solution"** — in fact this is the single most valuable combination in the whole feature: it's the strongest possible demand signal (I'm affected *and* I'll pay), and collapsing it into one row would make it impossible to express. `have_problem` without `willing_to_pay` (I'm affected, wouldn't pay) and `willing_to_pay` without `have_problem` (I see the market, I'm not personally affected, but I'd buy a solution — e.g. a business owner validating a problem their customers have) are both meaningful, distinct positions the product should be able to tell apart. A single `(problem_id, user_id)` uniqueness with boolean/nullable columns would force exactly one row to represent all three independent facts, making a partial update ("just add willing_to_pay, don't touch the other two") awkward and making "when did they add this specific signal" ambiguous (one `created_at`/`updated_at` for three different events). One row per signal, uniqueness per signal, is the correct model — same trade-off the project already made for `problem_evidence`/`problem_reports` (one row per fact, not one wide row with optional columns for every possible fact).

## 5. Signal Lifecycle

- **Create:** `POST` — creates a row. Blocked by the unique constraint (and a friendlier pre-check, matching the pattern already used for `ProblemReportService::create()`'s duplicate-report check) if the same `(problem, user, signal_type)` already exists.
- **Change mind (e.g. retract `willing_to_pay`):** `DELETE` — hard-deletes the row. No soft-delete, no status flag, no history table. This is the simplest correct behavior per the explicit instruction not to build event-sourcing without a real requirement — nothing in this domain currently needs "what did this user's signal look like at time T," only "what is it right now."
- **Update budget only:** `PUT` — updates `expected_budget` on the existing `willing_to_pay` row in place (no delete+recreate needed for something as small as revising a number).
- **Problem edited by admin/AI-accept (§ Phase 4B):** validations are untouched — they're about the underlying problem, not about a specific structured-field snapshot of it.
- **Problem archived:** existing validation rows are left as-is (they were legitimately given while the problem was published); no new validations can be created (§9). No cascading update/delete triggered by the status change itself.
- **Problem rejected:** moot — a problem can only reach `rejected` from `pending_review`, a status validations were never allowed on in the first place (§9), so no `problem_validations` rows can exist for a rejected problem.
- **Problem hard-deleted** (not a flow this system currently exposes, but the schema should behave sanely if it ever happens): `cascadeOnDelete` removes orphaned validation rows.

## 6. Budget Model

- **Relevant only to `willing_to_pay`** — `null` on every `have_problem`/`need_solution` row, enforced in the Form Request (`required_if`/`prohibited_unless`-style rule against `signal_type`), not the schema.
- **Optional even for `willing_to_pay`.** Forcing a number adds friction the task's own minimal-UX mockup doesn't ask for (§7) — "I'd pay, just don't have an exact figure" is a legitimate, still-meaningful signal. `null` here means exactly that: willing, amount unspecified. This keeps the interaction to one click for the common case, with the amount field as a genuine optional extra step, not a gate.
- **Currency:** implicit BDT (Taka) — no `currency` column. This is a single-market, Bangladesh-focused product (per `PROJECT_ARCHITECTURE.md` §1); adding a currency column now would be exactly the "column for a hypothetical future need" the project's own principles warn against. Revisit only if multi-currency becomes a real requirement.
- **Type:** unsigned integer, whole Taka — not decimal. This is a stated *expectation*, not a transaction amount; sub-Taka precision serves nothing and only invites false precision.
- **Zero:** not allowed (`min:1` in the Store request). Zero contradicts the signal's own meaning — a user who wouldn't pay anything should simply not select `willing_to_pay`.
- **Update:** yes, via `PUT` (§5) — a user should be able to revise their stated figure without retracting and re-adding the whole signal.
- **Public exposure:** **individual amounts are never shown**, to anyone, including the problem's own owner (§12). Only a coarsened aggregate is shown, and only once enough respondents exist to make any single figure non-attributable (a simple minimum-count threshold, e.g. `n ≥ 3` willing-to-pay signals with a stated amount, before an average/range is shown at all — below that, only the raw count of `willing_to_pay` signals is shown, with no amount information). This is a deliberate, cheap privacy control (one constant in the aggregation query), not a new subsystem.

## 7. Public UX

The task's own proposed mockup is sufficient and should not be expanded:

```
I have this problem too     127
I need a solution            94
I would pay                  31   (avg. ~৳3,200 — shown only once n ≥ 3)

[ I have this problem ]   [ I need a solution ]   [ I would pay ]
```

- Each button is an independent toggle, reflecting whether the *current viewer* has already given that signal (see §13's "embedded `my_signals`" proposal — the page needs this to render each button's active/inactive state without a second request).
- Clicking an inactive button creates the signal; clicking an already-active one retracts it. No separate "remove" UI element needed.
- Selecting/activating `willing_to_pay` reveals one optional field (`৳ ______`) inline, with its own small submit — exactly the mockup's shape, nothing added.
- No frequency/severity capture at validation time (§ below) — the mockup doesn't ask for it, and it isn't needed for MVP.
- The three buttons are **not rendered at all** on the viewer's own submitted problem (§9) — cleaner than showing them disabled, and avoids ever needing to explain in-UI why they're inert.

**Frequency and severity are not captured per-validator in this phase.** `problems.frequency`/`problems.severity` already exist as structured fields (submitter-provided, AI-suggested, admin-accepted) describing the problem itself. A *per-validator* "how often does this happen to you" is a genuinely different, arguably richer signal — but it's a second form field the task's own UX mock doesn't include, it isn't needed to satisfy this phase's stated goal ("measure genuine problem demand without making the interaction complicated"), and duplicating the concept without a concrete consumer for the per-user variant would be premature. If a real need appears later (e.g. the opportunity-analysis phase wants a distribution of "how often do affected people hit this," not just one structured value), it's a small additive column on this same table (`frequency` nullable on `problem_validations`, independent of `problems.frequency`) — not a redesign.

## 8. Authentication

**Validation requires authentication; viewing aggregate counts does not.** This mirrors the existing pattern exactly — `GET /problems`/`GET /problems/{slug}` are public, `POST /problems/{id}/report` requires `auth:sanctum` (Phase 4B). Anonymous validation is not designed: without an authenticated identity there is no key to enforce §4's uniqueness rule against, which means no duplicate-prevention at all — a guest could otherwise inflate any count from one browser by simply resubmitting. Requiring auth also gets rate-limiting and the existing inactive-user lockout (§16) for free, with zero extra code.

## 9. Self-Submitted Problems

**Not allowed — a problem's own owner cannot validate their own problem.** This is a product-model decision, not a technical one (allowing it would be equally simple to build): the entire purpose of these three signals is to measure demand *independent of the submitter*, who is already known to have the problem (that's what `raw_submission` already establishes — counting them again via `have_problem` would double-count the one fact the platform already has for free). Allowing self-validation would let a submitter trivially inflate their own problem's perceived demand, corrupting exactly the metric this feature exists to produce (and, later, exactly the metric `opportunity_score` would be computed from — §19). Enforced in the service layer (`ProblemValidationService::create()` rejects `problem.user_id === $user->id`) as the authoritative gate, with the UI additionally never rendering the buttons on the owner's own problem (§7) — the same "UI hides what the API would reject anyway" relationship already established between admin-role gating and the admin UI (`ADMIN_MODULES.md` §5).

## 10. Published-Only Rule

**Yes — validation is only accepted on a `published` problem.** A `draft`/`pending_review` problem isn't public yet (only its owner and admins can even see it), so there is no "community" to validate it; a `rejected` problem was never public. Enforced the same way `POST /problems/{id}/report` (Phase 4B) already enforces it: the service looks the problem up scoped to `published`, and a non-published/nonexistent id both resolve to `404` — no separate authorization error that would leak whether a non-public problem exists.

- **Problem → archived:** existing validations are left in place (§5) — they were valid signals given while the problem was legitimately public, and there's no reason to discard that history. New validations are blocked (the lookup above simply won't find an `archived` problem via the `published`-scoped query).
- **Problem → rejected:** not reachable with any validations attached (§5 — moot by construction).
- No cascading deletion is triggered by any status change — the only deletion path for a `problem_validations` row is an explicit user retraction (§5) or the problem itself being hard-deleted (§3's FK).

## 11. Public Counts (Aggregation Strategy)

**Dynamic database aggregation — no denormalized counters, no Redis, no analytics events, no precomputed score table.** At current scale, one query per problem-detail-page-load —

```sql
SELECT signal_type, COUNT(*) FROM problem_validations WHERE problem_id = ? GROUP BY signal_type
```

— against the composite (`problem_id`, `signal_type`) index (§3) is effectively free, and is the simplest thing that is actually correct (a denormalized counter can drift; this can't). This is a deliberate difference from the original Phase-0 sketch's `problems.solution_demand_count`/`willing_to_pay_count` columns, which Phase 4B already omitted for exactly the reason restated here (`DATABASE_DESIGN.md` §3: "their only writer... is out of scope"). Once this table exists, those two columns become *possible* to add — but the recommendation is still to wait until a real load problem is observed (e.g. a homepage "trending problems sorted by demand" view scanning many problems at once, which is a plausible future trigger) before adding write-time denormalization. This is a non-breaking change to make later: add the two columns, backfill once, maintain via a model observer on `problem_validations` — exactly the mechanism `DATABASE_DESIGN.md` §12 already describes for them.

## 12. Privacy Model

| Data | Public | Owner (of the problem) | Admin |
|---|---|---|---|
| Aggregate counts per signal | ✅ | ✅ | ✅ |
| Aggregate budget stat (n ≥ threshold only) | ✅ | ✅ | ✅ |
| Individual validator identity | ❌ | ❌ | ✅ (moderation only) |
| Individual `expected_budget` | ❌ | ❌ | ✅ (moderation only) |
| The current viewer's own signal state | ✅ (their own only) | — | — |

**Individual validation records are never public — not even to the problem's own owner.** A validator didn't consent to being identified to the submitter any more than to the general public; only aggregate demand should be visible to either. **Admins** see individual records purely as a moderation capability (investigating a suspected bot/spam pattern, or acting on a `problem_reports` complaint that references suspicious validation activity) — not exposed through any public-facing endpoint, the same boundary already drawn around `problems.admin_notes`/`raw_submission` in Phase 4B (`AdminProblemResource` vs. `ProblemResource`).

## 13. API Proposal (not implemented)

```
POST   /api/v1/problems/{id}/validations              body: {signal_type, expected_budget?}
PUT    /api/v1/problems/{id}/validations/{signalType}  body: {expected_budget}  — update in place, willing_to_pay only
DELETE /api/v1/problems/{id}/validations/{signalType}  retract
GET    /api/v1/problems/{id}/validation-summary        public aggregate: {have_problem: 127, need_solution: 94, willing_to_pay: {count: 31, avg_budget: 3200|null}}
```

`{signalType}` in the path (not a synthetic numeric id) — since uniqueness is `(problem, user, signal_type)`, the signal type itself *is* the resource identifier from the authenticated caller's point of view; there's no reason to expose or require a surrogate id the client would otherwise have to look up first.

**The current viewer's own signal state** (needed to render each button's active/inactive state, §7) is proposed as an addition to `ProblemResource`'s public detail response — e.g. `my_signals: ["have_problem", "willing_to_pay"]` when authenticated, omitted/`null` for a guest — rather than a separate round-trip. This is the one place a dedicated `GET .../my-validation` endpoint was considered and set aside: embedding costs one cheap indexed query added to a request the page is already making, versus a second full request on every problem-detail page load.

## 14. My Validations (Global) — deferred, not MVP

`GET /api/v1/my/validations` (validations across *every* problem, not one) is **not required for MVP**. The one UX need that's actually load-bearing — "does the current user already have a signal on *this* problem" — is fully covered by the embedded `my_signals` field (§13). A cross-problem "everything I've validated" view is a nice-to-have activity page, not something any proposed screen in this document depends on. It's also a trivial, non-breaking addition later — a single `WHERE user_id = ?` query against the `user_id` index already specified in §3 — so there's no cost to deferring it.

## 15. Admin Requirements

**No dedicated admin validations module for MVP.** Aggregate signals are already visible wherever the public summary is (§11), including on the admin Problem review screen. What *is* recommended, scoped narrowly to actual moderation need:

- The admin Problem detail screen (`ProblemDetail.vue`, Phase 4B) can show the same validation-summary breakdown alongside the existing evidence/reports panels — read-only, no new store beyond what §22 already proposes.
- A single admin capability to **delete one validation row** (not a full CRUD/list UI) — for the concrete case of an admin confirming abuse (e.g. via an existing `problem_reports` complaint, or an obviously bot-generated spike) and needing to remove it. This is one endpoint (`DELETE /admin/problems/{id}/validations/{validationId}`), not a queue/list screen, and is itself deferrable until a real abuse case is observed rather than built speculatively.
- No separate "validations moderation queue" — there is no per-validation content to moderate (no free text beyond an optional budget number), unlike `problem_reports`, which exists specifically because reports carry a reason and a note worth triaging.

## 16. Abuse Prevention

Minimum protection, in order of how much they actually cost to build:

1. **Authentication** (§8) — free, already required.
2. **Unique constraint** `(problem_id, user_id, signal_type)` (§4) — free, DB-enforced, the primary defense against trivial duplicate-inflation.
3. **Inactive-user lockout** — already free: `AuthenticationService::login()` already refuses to authenticate an inactive user (`User::STATUS_INACTIVE`, Phase "User System"), so a deactivated account simply can't reach this endpoint at all. Nothing new to build.
4. **Rate limiting** — one `throttle:validations` middleware entry on the mutating routes, consistent with `API_DOCUMENTATION.md` §11's existing stated convention for public write endpoints (submit problem, comment, validate, report were already named there as a group).
5. **Published-only + self-validation block** (§9, §10) — closes off the two most obvious ways to game a specific problem's numbers.
6. **No dedicated "report a validation" mechanism.** Individual validations are never visible to anyone but the validator and admins (§12), so there's nothing for a regular user to see and report in the first place — the existing `problem_reports` mechanism (reporting the *problem*) remains the right outlet if a user suspects a problem's numbers look manipulated.

**Explicitly not recommended**, per the task's own instruction and because nothing above justifies the cost: CAPTCHA, a third-party anti-abuse/fraud service, or any bespoke fraud-scoring system. If bot-driven abuse becomes real and measurable, the first upgrade is tightening rate limits and/or requiring email verification at registration (already a documented-but-unbuilt gap, `API_DOCUMENTATION.md` §2) — not a new subsystem here.

## 17. ER-Style Relationship Summary

```
users ──< problem_validations >── problems
```

One new table, two existing FKs. No pivot, no polymorphism, no second table for budget.

### Proposed CORE (this phase, once authorized)

| Table | Purpose |
|---|---|
| `problem_validations` | `have_problem` / `need_solution` / `willing_to_pay` signals, one row per (problem, user, type) |

### Explicitly NOT part of this table/phase

| Concept | Where it actually belongs |
|---|---|
| "I'm building this" | A future `builder_interests`/`builder_projects` relationship (already designed, `DATABASE_DESIGN.md` §5) — a commitment, not a passive signal (§20 below) |
| Per-validator frequency/severity | Deferred entirely (§7) — no column anywhere yet |
| `opportunity_score` | Still deferred (`PROBLEM_DOMAIN_DESIGN.md` §12) — this table supplies its future inputs (§19), doesn't compute it |
| Denormalized `problems.solution_demand_count`/`willing_to_pay_count` | Deferred until dynamic aggregation (§11) is a proven bottleneck |

## 18. Important Trade-offs

1. **One row per signal, not one row per (problem, user).** Enables independent per-signal timestamps, trivial future signal types (a code change, not a migration), and clean partial create/update/delete — at the cost of a user's "full validation state" on a problem being 0–3 rows instead of 1. Given §4's analysis, this cost is worth it.
2. **Hard delete on retraction, no status column, no history.** Simpler schema and simpler service logic, at the cost of not being able to answer "what did this user say six months ago" if that question ever becomes a real product need. Accepted, per the explicit instruction not to build history without a requirement — revisit only if one appears (e.g. fraud investigation needing a paper trail, at which point an audit log — not a status column on this table — is the right tool).
3. **`expected_budget` optional even for `willing_to_pay`.** Lower friction, more signals collected, at the cost of the aggregate budget stat (§6, §11) having a smaller sample than the raw `willing_to_pay` count. Accepted — a coarser, privacy-safe stat from a smaller-but-still-useful sample is preferable to forcing every willing-to-pay signal through a number field.
4. **Dynamic aggregation over denormalized counters.** Always-correct, zero write-time cost, at the cost of a (currently trivial) read-time query per problem page. Accepted at current scale; explicitly flagged as the first thing to revisit if traffic ever makes it not-trivial.
5. **No admin validations list/queue.** Less admin tooling built ahead of a demonstrated need, at the cost of an admin currently having no easy way to browse individual signals outside the one narrow delete capability proposed (§15). Accepted — matches the task's explicit "don't build an admin module if aggregate signals are sufficient" framing.

## 19. Opportunity-Score Compatibility (not built now)

This design does not block the future opportunity-score phase (`DATABASE_DESIGN.md` §6, `PROBLEM_DOMAIN_DESIGN.md` §12) — it's designed to feed it directly, without a redesign:

| Future score input | Source, once this table exists |
|---|---|
| `demand_score` | `COUNT(*) WHERE signal_type = 'need_solution'` (or `have_problem`, or both, per whatever weighting is decided then) |
| `willingness_to_pay_score` | `COUNT(*) WHERE signal_type = 'willing_to_pay'` + aggregate `expected_budget` |
| `growth_score` | The same counts, bucketed by `created_at` over time (this table's per-row timestamps already support a time-series query with no schema change) |
| `frequency_score` / `severity_score` | Still sourced from `problems.frequency`/`problems.severity` (§7 — deliberately not duplicated here) |
| `affected_people_count` input | Already exists as a separate `problems` column (Phase 4B), independent of this table |

No score is computed in this phase — this table is confirmed to already carry the raw material a future `OpportunityScoreService` would need.

## 20. Builder-Signal Compatibility (not built now)

**"I'm building this" should *not* become a fourth `signal_type` here.** It represents a categorically different relationship — a commitment to build, not a passive demand signal — and the original design already anticipated this correctly with a dedicated future `builder_interests` table (`DATABASE_DESIGN.md` §5, `problem_id` + `user_id` + `note`, unique per problem/user) plus a richer `builder_projects` entity for an actual in-progress solution (stage, status, links). Mixing it into `problem_validations` would force `signal_type = building` to somehow also carry stage/status/links data that the other three signal types never need, exactly the kind of "one wide table trying to be several different things" this document's own §4 analysis argues against. This section reconfirms that existing decision rather than revisiting it — nothing here changes because of it.

## 21. AI

Not touched by this phase. Aggregate validation signals (counts, budget stats) are plausible future input to an `analyzeOpportunity()` AI call (`AI_ARCHITECTURE.md` §7) once the opportunity-score phase is built — but that's a future consumer reading this table, not a reason to add anything AI-related now.

## 22. Frontend State Architecture (not implemented)

Follows `PROJECT_ARCHITECTURE.md` §7 exactly — no new pattern, no new store, no `problemValidationService.js` in either app.

**Nuxt** (`frontend/app/modules/problems/stores/problems.js` — the existing Phase 4B store gains actions, not a new module):
```js
validate(problemId, signalType, { expectedBudget } = {})   // POST
updateValidation(problemId, signalType, expectedBudget)    // PUT
retractValidation(problemId, signalType)                   // DELETE
fetchValidationSummary(problemId)                           // GET — or read from the Problem detail response directly (§13)
```
Each calls `useApi().request()` directly, owning its own `loading.validate`/`errors.validate` slice, same shape as every existing action in that store. `my_signals` (§13) arrives embedded in `fetchProblem()`'s own response — no separate fetch.

**Admin** (`admin/src/modules/problems/stores/problems.js` — gains one action, if §15's single delete capability is ever built): `deleteValidation(problemId, validationId)`, `confirm: true` (this is a moderation delete, the one genuinely destructive action in this whole feature).

No validation state belongs in `stores/common.js` in either app — it's per-problem, per-user state, not shared reference data.

## 23. UX State (not implemented)

Three small, independent per-signal states — not one combined state machine, and no "changing signal" state distinct from a plain update:

```
not_validated → (click) → submitting → validated
validated → (click again) → submitting → not_validated   (retraction)
any state → error → back to prior state, inline message shown
```

`willing_to_pay`'s optional budget field is just a small inline form that appears once that one signal is `validated`, with its own `submitting`/`error` pair for the `PUT` — not a fourth top-level state. This satisfies the explicit instruction to avoid a complex state machine: four states, reused three times (once per button), no cross-signal coupling.

## 24. Test Requirements (define now, build with implementation)

- Guest cannot create/update/delete a validation (`401`).
- Authenticated user can create each of the three signal types independently, and all three simultaneously.
- Only a `published` problem accepts a validation (`404` for draft/pending_review/rejected/archived, matching the existing "don't confirm a non-public problem exists" convention).
- Duplicate `(problem, user, signal_type)` is rejected (`422`), with a clear field error.
- Different signal types from the same user on the same problem coexist without conflict (§4).
- `expected_budget` validation: rejected when present on `have_problem`/`need_solution`; accepted as optional (including absent) on `willing_to_pay`; rejected when `0` or negative.
- A user can update their own `willing_to_pay` row's `expected_budget` via `PUT`.
- A user can retract any of their own signals via `DELETE`; retracting a signal that doesn't exist is a clean `404`, not a `500`.
- A user cannot modify or delete another user's validation row (`404`, ownership-scoped lookup — same pattern as `MyProblemController`'s "wrong owner ⇒ 404" convention).
- The problem's own owner cannot validate their own problem (`403`/`422` — exact status decided at implementation time, consistent with how similar "not allowed for this actor" cases were handled in Phase 4B).
- A problem that transitions to `archived` after already having validations keeps them (no cascading deletion), and stops accepting new ones.
- Aggregate counts (`validation-summary`) are correct after creates/updates/deletes, including the `n ≥ threshold` gate on the budget stat (verify both below- and above-threshold behavior).
- `my_signals` on the Problem detail response correctly reflects the authenticated caller's own state and is absent/empty for a guest or a user with no signals.
- An inactive user cannot authenticate at all, and therefore cannot validate (covered indirectly by the existing authentication tests, but worth one explicit regression test here).
- If §15's single admin-delete capability is built: `401` guest, `403` non-admin, `200` admin; deleting removes exactly the targeted row and nothing else; aggregate counts update accordingly.
