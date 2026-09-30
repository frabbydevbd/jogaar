# Jogaar Bangladesh — Problem Opportunity & Demand Intelligence Design

## Phase 5.12 status

**Implemented** (admin-only, exactly §4/§7's "Recommended next" scope — nothing beyond it): `ProblemValidationService::uniqueValidatorCount()` and `multiSignalCount()`, both dynamically computed at read time on the single-item `GET /api/v1/admin/problems/{id}` response only (`AdminProblemResource` → `unique_validators`/`multi_signal_count`), displayed as two plain labeled numbers in `ProblemModerationPanel.vue`. The public `ProblemResource`/`/problems[/slug]` response is untouched and still exposes exactly the three raw per-signal counts it always has.

**Still deferred** — everything else in §14/§15/§21 remains deferred, none of it built by this phase: any persisted score (column or table), budget aggregation (mean/median/range) and its display, velocity/trend metrics and their supporting index, category/industry/location-segmented dashboards, any public-facing demand label/badge/"trending" indicator/ranking/leaderboard, a demand-based public sort/filter, async computation or caching of any opportunity metric, `settings`-driven scoring weights, AI-assisted `analyzeOpportunity()`, Builder-derived "unmet demand" (Builder doesn't exist yet), and any new geographic model.

**Status: architecture review only** (for everything in this document beyond the Phase 5.12 status above). No migrations, models, controllers, services, routes, stores, or UI exist for this document's proposals. Everything here is either **Current** (already shipped, Phase 4C), **Recommended next** (small, low-risk, dynamic-only additions this document argues for but does not implement), **Deferred** (a real future need, explicitly not ready yet), or **Future** (a possible later stage, not a commitment). This document was written after re-reading the actual Phase 4B/4C implementation — `problems`, `problem_validations` (migration, model, `ProblemValidationService`, `ProblemValidationController`), `ProblemResource`, the Nuxt `ValidationButtons.vue`, and the admin `ProblemModerationPanel.vue` — and the existing `PROBLEM_VALIDATION_DESIGN.md`, `PROBLEM_DOMAIN_DESIGN.md`, `DATABASE_DESIGN.md`, `API_DOCUMENTATION.md`.

## 1. Purpose

Phase 4C shipped three independent, unweighted community signals (`have_problem`, `need_solution`, `willing_to_pay`) with per-type aggregate counts, exposed publicly and to admins as three raw numbers. This document asks: does Jogaar need anything more than that right now — a derived metric, a score, a table — and if so, what, and if not, what should happen instead.

**Headline recommendation**: not yet, beyond a small set of *dynamically computed, non-persisted* metrics (unique validators, multi-signal depth) that are direct, low-risk extensions of the aggregation Phase 4C already built. No persisted score, no new table, no new column, no new API, no new UI is justified by the evidence available at this stage. The reasoning for that conclusion, and the concrete evolution path if evidence changes, follows below.

## 2. Current Data Capabilities (verified against the actual code)

- `problem_validations`: `id`, `problem_id` (FK, `cascadeOnDelete`), `user_id` (FK), `signal_type` (plain string), `expected_budget` (nullable unsigned int), `created_at`/`updated_at`. Unique `(problem_id, user_id, signal_type)`. Indexes: the same unique composite, `(problem_id, signal_type)`, and `user_id`. **No index on `created_at` alone or in combination with it beyond what the composite incidentally provides.**
- `ProblemValidationService::summary()` already computes exactly `{have_problem: N, need_solution: N, willing_to_pay: N}` via one `GROUP BY signal_type` query — no per-user detail, no budget aggregation, no unique-validator count.
- `ProblemValidationService::mySignals()` returns the current viewer's own signal types only.
- `ProblemResource` (public) carries `validation_summary`, `my_signals` (auth-gated), and `is_own_problem` (viewer-relative boolean, never reveals actual submitter identity) — attached only on the single-item detail response (`GET /problems/{slug}`), never on the paginated list, to avoid N+1 query cost.
- `AdminProblemResource` carries the same `validation_summary`.
- `ProblemService::listPublic()`/`listAdmin()` support sorting only by `published_at`/`created_at` (`SORTABLE_COLUMNS` — confirmed in code). **There is no "sort by demand" today.**
- `problems` has no denormalized counters, no `opportunity_score`, no `is_featured`/`duplicate_of_id` (all deliberately omitted in Phase 4B, documented in `DATABASE_DESIGN.md` §3).
- No Redis, no analytics-events table, no caching layer anywhere in this project (`CACHE_STORE=file`, `QUEUE_CONNECTION=sync` in the actual `.env`).
- `problems.location_id IS NULL` already collapses "deliberately nationwide" and "location not yet specified" into one state (`PROBLEM_DOMAIN_DESIGN.md` §6, a known, accepted simplification — relevant to §13 below).
- Builder entities (`builder_interests`, `builder_projects`) are fully undesigned-in-code — only sketched in `DATABASE_DESIGN.md` §5, not built.
- AI infrastructure (`ai_providers`/`ai_jobs`/`ai_logs`, `AiProviderInterface`) exists and works for problem *structuring*; no real provider is connected (`StubAiProvider` only); `analyzeOpportunity()` is not implemented on the interface.

## 3. Signal Semantics

**Documented product semantics** (from `PROBLEM_VALIDATION_DESIGN.md` §2, actually written into the approved design):
- `have_problem` — the validator personally experiences the problem. Base demand signal.
- `need_solution` — the validator actively wants it solved, not merely experiences it.
- `willing_to_pay` — the validator would pay for a solution; optionally carries a non-binding `expected_budget`.

**Assumption, not fact**: that same document's prose informally called `willing_to_pay` "the strongest signal" and `need_solution` "slightly stronger" than `have_problem`. Re-examined here under scrutiny, this ordering is **not evidence-based** and should not be treated as settled:

- `willing_to_pay` is a **costless, non-binding claim** — Phase 4C deliberately made `expected_budget` optional and explicitly "a stated intent, not a real transaction" (`PROBLEM_VALIDATION_DESIGN.md` §6). Behavioral-economics "cheap talk" (stated willingness-to-pay reliably overstates real demand when nothing is actually at stake) is a well-documented phenomenon and directly applies here — a click costs nothing, unlike an actual payment. This *undermines*, not supports, the naive assumption that `willing_to_pay` should automatically dominate a future formula.
- `have_problem` is the lowest-friction signal — plausibly the *least* discriminating (almost anyone mildly annoyed could click it), while `need_solution` requires a more deliberate "yes, actively fix this" stance.
- **Overlap is real and intentional**, not a data-quality issue: the schema allows any subset of the three per user (`PROBLEM_VALIDATION_DESIGN.md` §4 already validated `willing_to_pay` without `have_problem` — e.g. a business owner validating a problem their *customers* have, not themselves). `need_solution` does not imply `have_problem` in the schema either. Any future formula must not assume a strict ladder (`have ⊂ need ⊂ pay`) — it isn't one.

**Future hypothesis, not a decision**: a formula *might* eventually weight `willing_to_pay` more heavily than `have_problem` — but only once there is real behavioral evidence that it predicts something real downstream (e.g., once Builder/monetization exists, does a high `willing_to_pay` count actually correlate with real paying customers?). Until then, treating any signal as inherently "worth more" is an invented weight, exactly what this review was asked not to do.

## 4. Unique Validators vs. Signal Count vs. Multi-Signal Depth — IMPLEMENTED (Phase 5.12, admin-only)

Because a single user's multiple signals are three separate rows, three distinct, non-interchangeable numbers exist:

1. **Per-signal-type count** (`COUNT(*) GROUP BY signal_type`, filtered to one type) — what `ProblemValidationService::summary()` already computes. **Not ambiguous**: the unique constraint guarantees each count already represents distinct people *for that signal type*. No double-counting bug exists in what's shipped today.
2. **Total signal rows** (`COUNT(*)` across all types) — would double- or triple-count an engaged multi-signal user relative to a single-signal user. **Not currently computed anywhere, and should not be introduced as a headline "demand" number** — it conflates "how many people" with "how enthusiastically."
3. **Unique validators** (`COUNT(DISTINCT user_id)`) — the actual number of distinct humans who engaged at all. **Not currently computed.** This is the correct number for any future "N people are engaged with this problem" framing, and the one any future implementer must use instead of #2.
4. **Multi-signal depth** (e.g. count of validators with 2+ signal types, or an average signals-per-validator) — a genuinely different, richer dimension (breadth of conviction, not raw reach). Also not currently computed.

**Recommendation**: #1 stays the public/admin default (unchanged). #3 and #4 are reasonable **Recommended next** additions — cheap, dynamic (`COUNT(DISTINCT ...)`, a `GROUP BY user_id HAVING COUNT(*) > 1` subquery), no schema change — but are not built by this document. #2 should never be exposed as a standalone metric.

## 5. Budget Semantics for Future Opportunity Intelligence

Extends, does not relitigate, `PROBLEM_VALIDATION_DESIGN.md` §6's already-settled privacy stance (individual budgets never public, aggregate only above a minimum sample size). New considerations specific to using budget as an *opportunity* input:

- **Mean vs. median**: a single outlier (one troll entering an absurd figure, or one genuine enterprise buyer) distorts a mean badly at the sample sizes this platform will have for a long time. **Median is the more defensible statistic if/when this is ever built** — not decided now, just the leaning worth recording.
- **Range/percentiles**: risk narrowing toward individual identification at low sample counts, same reasoning as the mean — reaffirm the existing `n ≥ 3`-style threshold idea rather than inventing a new one.
- **Outliers**: no technical fix without moderation, which doesn't exist for this data today. A reason to keep budget aggregation deferred until there's a review mechanism for implausible values, not a reason to build one now.
- **One-time vs. recurring ambiguity — a genuine, currently unresolved product gap**: the schema and the UI (`ValidationButtons.vue`'s placeholder is just "৳ ___") never establish whether a stated figure means "I'd pay this once" or "I'd pay this monthly." This is not an architecture problem to solve — it needs a product/copy decision *before* any aggregate figure is ever treated as meaningful, since "average ৳3,200" means something completely different under each interpretation.
- **Currency**: already correctly BDT-only, single-market — no change.
- **Privacy**: unchanged from Phase 4C — never individual, never below the sample-size floor.

**Conclusion**: budget aggregation stays fully **Deferred**. If it's ever built: use median, keep a minimum-sample floor, and resolve the one-time/recurring ambiguity as a product decision first.

## 6. Problem Age and Validation Velocity

**Age**: an old problem with many cumulative validations and a new problem accumulating them rapidly measure two different things — total stock of demand vs. rate of new demand — and should not be blended into one number. Any time-decay weighting (e.g. exponential recency bias) would be an invented parameter with nothing to calibrate it against yet, the same "arbitrary weight" risk flagged throughout this document. **Recommendation**: if ever exposed, keep "total" and "recent" as separate, plainly-labeled dynamic numbers, never a single decayed blend.

**Velocity**: `problem_validations.created_at` (already present, already a real timestamp on every row) is **sufficient** to compute "validations in the last N days" on demand — no analytics/event infrastructure is needed, confirming the task's own instruction that none should be added. The one real gap: the current composite index `(problem_id, signal_type)` doesn't help a `created_at` range query — a dedicated `(problem_id, created_at)` index would help *if* a velocity query is ever built and actually run often enough to matter. **Not created now** (§16, §20) — noted as a future candidate only.

**Abuse interaction with velocity** (see also §9 below): if a "validations this week" metric is ever built, it must be based on distinct-user-first-signal timestamps or be resistant to delete-then-recreate cycling — a user retracting and re-adding the same signal (already fully supported, Phase 4C) could otherwise inflate a naive "new activity" count. A concrete design caution for whoever eventually builds this, not something to solve now.

## 7. Public vs. Admin Intelligence — admin recommendation IMPLEMENTED (Phase 5.12)

**Public — Current, unchanged, remains correct**: the three raw per-signal counts. Nothing else.

**Public — explicitly not recommended at this stage**: a qualitative demand *label* (e.g. "High Demand" badge) is a discretized score in disguise — it requires the same unvalidated threshold-picking as a numeric score and carries the same risks (§8, §14), just with a friendlier face. A "trending" indicator requires velocity data that isn't built (§6) and would overstate confidence the platform doesn't have yet. Aggregate budget display stays gated behind the sample-size floor from §5, which most problems won't clear for a long time. **None of this is built, and none of it should be, without the evidence described in §12.**

**Admin — Current**: the same three raw counts, already shown read-only in `ProblemModerationPanel.vue`.

**Admin — Recommended next**: since admins already see far more sensitive data than the public (raw_submission, admin_notes), showing §4's unique-validator count and multi-signal depth to admins carries materially lower risk than showing it publicly, and directly helps moderation triage ("is this really 40 different people, or 10 people who clicked all three buttons"). Still not built by this document — flagged as the most defensible "recommended next" UI change, for a future, separate implementation step.

## 8. Builder Compatibility (analysis only — Builder is not designed here)

Builder-side concepts map onto opportunity intelligence as follows, without designing Builder itself:

- **Builder interest** ("I'm building this") — already deliberately kept out of `problem_validations` (`PROBLEM_VALIDATION_DESIGN.md` §20, reaffirmed not redesigned here) and belongs in a future `builder_interests` table. For opportunity framing, this is a **supply-side** signal, categorically different from the three **demand-side** signals here. If ever shown together, they should be two clearly separate, separately-labeled numbers ("127 have this problem" / "3 builders interested") — never merged into one blended score, since merging supply and demand into a single number would actively mislead about what's actually scarce.
- **Builder commitment, active project, launched solution** — a mature pipeline stage. A problem that already has an active or launched solution arguably represents **less** remaining opportunity for a *new* builder, not more — the inverse of what a naive "add builder activity to the score" instinct would do. Any future scoring work needs to treat "unmet demand" (demand signals *minus* evidence of an existing active solution) as the actual target concept, not raw demand alone. This is a real design tension to flag for whoever eventually designs Builder + opportunity scoring jointly — not resolved here.
- **Early users, revenue** — even further downstream, genuinely Analytics-phase territory (tracking outcomes of a launched solution), not Problem-level opportunity intelligence.

## 9. AI Compatibility (analysis only — no provider is implemented here)

Consistent with the Step 09.1 discovery already produced for this project: deterministic database computation should own every number this document discusses (raw counts, unique validators, multi-signal depth, budget statistics, velocity, category/location breakdowns) — all of these are facts a SQL query answers correctly, transparently, and cheaply. **AI's role starts where interpretation begins**, not where counting does: is a given demand pattern unusual *for this category*, does a multi-signal cluster suggest urgency, how should a budget figure be read against category norms, is there a plausible existing competitor. This is exactly the boundary `AI_ARCHITECTURE.md` §7 already committed to for the (still unbuilt) `opportunity_score`: the final number is always a deterministic, admin-configurable-weight computation from *accepted* component values — AI may propose a component, a human reviews it, the formula that combines components is never itself AI-generated. Nothing in this document changes that boundary; it only reaffirms that the raw inputs a future `analyzeOpportunity()` call would consume (counts, unique validators, budget stats, velocity, category/industry/location) are exactly what §2–§6 above already make available or trivially computable, with no redesign required when that phase starts.

## 10. Category / Industry / Location Segmentation

`problems.category_id`/`industry_id`/`location_id` are already indexed (Phase 4B) and `location_id` already resolves through the existing division→district→upazila hierarchy (Phase 1) — **no new geographic model is needed** for segmentation. A category- or location-scoped demand count is already a `WHERE category_id = X GROUP BY signal_type` query away, using infrastructure that exists today.

**One real limitation, already known and already accepted** (`PROBLEM_DOMAIN_DESIGN.md` §6): `location_id IS NULL` means "deliberately nationwide" and "location not yet specified" are indistinguishable. A future "show nationwide demand" view would silently include both — worth reconfirming as a known gap here, not a new one, and not worth fixing until segmented location intelligence is an actual, validated need.

Segmentation belongs in: **future admin reporting** and **future search/discovery** (§13) — both are read-side query additions against the existing schema, not raw-aggregation infrastructure changes. It could also become useful **AI context** later (§9 — "is N willing-to-pay signals a lot for Healthcare specifically" needs a category baseline) — explicitly a later idea, not proposed for building now.

## 11. Abuse and Manipulation

**Already in place, reaffirmed, not redesigned**: authentication required, inactive-user lockout (enforced at login, not per-request — a documented, intentional architectural choice, not a gap), the unique `(problem_id, user_id, signal_type)` constraint, published-only validation, self-validation block, and a documented (though, as of this writing, not yet code-implemented — see `API_DOCUMENTATION.md` §11 vs. an actual `grep` for `throttle` middleware, which currently finds none) rate-limiting convention.

**Risks specific to opportunity intelligence, beyond what Phase 4C already defends against**:
- **Multiple accounts per person / coordinated validation campaigns** — not detectable by anything in this schema (no fingerprinting, no email-domain heuristics), and the task explicitly rules out CAPTCHA/fraud-detection infrastructure. **Accepted risk at MVP scale**, same posture Phase 4C already took — revisit only if actually observed, using the existing `problem_reports` mechanism as the escape hatch (an admin who suspects manipulation can already act on a report; no new tooling needed for that).
- **Repeated signal switching inflating a future velocity metric** — a real, *newly introduced* risk specifically caused by building §6's velocity feature, not present in anything shipped today. The concrete mitigation (count first-given timestamps, not raw event history) is noted there as a design constraint for that future work.
- **Fake `willing_to_pay` / budget manipulation** — directly connects to §3's "cheap talk" analysis: a non-binding claim is inherently more gameable than a real transaction would be, which is exactly why no formula should treat it as automatically authoritative.
- **Sudden validation spikes** — worth an admin-visible flag eventually, but that's monitoring/analytics tooling belonging to the Analytics phase, not Problem-level opportunity intelligence.

**Sufficient for MVP?** Yes — provided nothing in this document's "Deferred" list is built prematurely. Raw, unranked counts are low-stakes even if gamed (a manipulated count is still transparently "just a count"); a persisted, ranked score raises the stakes of manipulation considerably, which is itself an argument for not building one yet (§16 as well).

## 12. Persistence Decision

Evaluated against the actual current constraints (MySQL only, no Redis, simple Laravel architecture, current/expected validation volume manageable):

- **A — dynamic calculation**: matches every current constraint exactly. Zero new infrastructure, extends the exact pattern already shipped for `validation_summary`.
- **B — persisted `problems` column**: requires deciding a recompute trigger (an observer, a job, or manual-only) *and*, more fundamentally, requires a formula — which §3–§5 above establish is not yet validated by any real evidence. Persisting an unvalidated formula's output is premature independent of infrastructure concerns.
- **C — separate table**: same formula-validation problem as B, plus meaningfully more schema/write-path/read-path surface, only clearly justified once a genuine time-series/historical-trend need is validated (Stage 3+, §14) — not now.
- **D — asynchronous calculation**: not currently justified. The aggregate queries this document discusses (`COUNT`, `COUNT DISTINCT`, `GROUP BY`) are cheap at current and reasonably-projected volume against the existing indexes; async only becomes relevant once a computation genuinely can't run inline (e.g. an actual AI call, which is explicitly out of this document's scope).
- **E — cached**: no Redis exists, and Phase 4C's own already-accepted reasoning ("dynamic aggregation... revisit only if a real load problem is observed") applies unchanged here — caching a query this cheap would be premature optimization.

**Conclusion, consistent with §2's headline**: dynamic calculation only, computed at read time via plain SQL, exactly extending the pattern already established for `validation_summary`. No persistence layer of any kind is justified at this stage.

## 13. Search / Discovery Compatibility

The current relational structure already supports, **without any schema change**:
- "Problems with strong demand" / "many people willing to pay" — a per-signal-type count filter/sort, expressible as a single `withCount()`-style query on the existing indexed columns (not an N+1 risk if written carefully — the same care `ProblemController::show()` already takes to keep this off the paginated *list* response applies directly here: a demand-based sort on the public *list* is a bigger, deliberate design decision than the single-item detail endpoint's existing per-row aggregation, and should be scoped as its own future step, not assumed free).
- Filter by category/industry/location — already fully supported (`ProblemService::listPublic()`'s existing filters).
- "Trending recently" — needs §6's velocity work first; a bigger lift, explicitly not ready.

**Future indexes that may become useful, not created now**: a dedicated `(problem_id, created_at)` index on `problem_validations` (velocity queries, §6); possibly a covering index to support demand-based sort on the public list, only if that sort is actually built and shown to need it under real load.

## 14. If a Formal Score Remains Deferred — What Should Exist Instead

**Expose instead**: the three raw counts (unchanged), plus, once actually built as a separate future step, `unique_validators` and `multi_signal_count` (§4) — both dynamic, both honest, neither a fabricated single number.

**Preserve now**: nothing new needs to start being written. `problem_validations` already captures every raw fact (`signal_type`, `expected_budget`, `created_at`, per user) any future metric in this document would need — the same "keep raw data intact, derive metrics later" discipline Phase 4B already applied to `raw_submission` vs. structured fields applies here to validation rows vs. any future derived aggregate.

**Evidence needed before a persisted score is justified** (qualitative, not invented thresholds — the task explicitly warns against fabricating numeric gates without justification):
- A meaningful volume of *published* problems carrying validations at all — not a handful, enough that "high vs. low demand" comparisons are statistically meaningful rather than noise on single-digit counts.
- Per-signal-type counts that are routinely more than a few units — at very low counts, any score is trivially dominated by one or two people and easily gamed.
- An actual, observed workflow (admin or, later, Builder) that is *currently blocked* by having to look at three separate numbers — if nobody is struggling with that today, a score would be solving a problem nobody has yet.
- Some real behavioral signal about whether `willing_to_pay` predicts anything downstream (§3) — without this, any weight assigned to it is still a guess, not evidence.
- Existence of the `settings` module (admin-configurable weights, already flagged as a prerequisite by the Step 09.1 AI discovery) so a formula can be tuned without a deploy once real data starts arriving.

## 15. Recommended MVP Model

1. **Calculate now**: exactly what's already calculated (`ProblemValidationService::summary()`). Nothing else is built by this document.
2. **Store now**: nothing new. Existing schema is sufficient.
3. **Display publicly**: exactly the current three raw counts. No score, badge, label, ranking, "trending" indicator, or budget aggregate.
4. **Admins see**: the current three raw counts (unchanged). §4's unique-validator/multi-signal metrics are the most defensible *next* addition, not built here.
5. **Deferred**: any persisted score (column or table), budget aggregation, velocity/trend metrics, category/location-segmented dashboards, any public label/badge/ranking, async computation, caching, demand-based public sort/filter.
6. **Builder should eventually consume**: the same raw + dynamic demand facts described here — never a pre-blended score — plus, once it exists, its own interest/commitment data kept as a clearly separate supply-side signal (§8).
7. **AI should eventually consume**: raw counts, dynamic metrics, category/industry/location, and (once built) budget aggregates and velocity, purely as *input* to an advisory, human-reviewed suggestion — never as the source of truth for the basic counts themselves (§9).

## 16. Future Evolution (possible, not committed)

- **Stage 1 — Raw community signals.** Current state, shipped in Phase 4C.
- **Stage 2 — Deterministic demand metrics.** Unique validators, multi-signal depth, simple ratios — dynamic, not persisted. This document's own "recommended next," low-risk, no schema change.
- **Stage 3 — Discovery/ranking support.** Sort/filter by demand on the public list, segmented category/location views. Needs Stage 2's metrics to exist and a real, validated product need for ranking.
- **Stage 4 — Builder intelligence.** Once Builder entities exist, "unmet demand" becomes a meaningful derived concept distinguishing raw demand from demand already being served (§8).
- **Stage 5 — AI-assisted opportunity analysis.** `analyzeOpportunity()`, advisory component scores, admin-accepted, final formula still deterministic (§9). Requires `settings`-driven weights and real behavioral evidence (§14) before any signal — especially `willing_to_pay` — is given real numeric weight.

These are possible future stages contingent on real evidence at each step, not a roadmap this project is committed to executing in order, on any timeline, or at all.

## 17. Database Impact

- **Required now**: none.
- **Recommended later, only once its triggering stage is validated**: `settings` table (Stage 5 prerequisite); a `(problem_id, created_at)` index on `problem_validations` (Stage 3, only if velocity queries are actually built and measured to need it); opportunity score column(s)/table (Stage 5, only with the evidence described in §14).
- **Should NOT be made, at any point without the evidence above**: any score column/table now; any denormalized validation counter (already rejected by Phase 4C's own design, reaffirmed here); any currency/budget-tier column now; any new geographic model (§10 — existing hierarchy is sufficient); any analytics/event table (§6 confirms existing timestamps already suffice).

## 18. API Impact

The current `GET /problems/{slug}` response (`validation_summary`, `my_signals`) is **sufficient for the current stage** — no new endpoint is justified. If Stage 2's dynamic metrics (§4) are ever added, their natural home is the same `validation_summary` object on the same existing detail response — the identical pattern Phase 4C already used to add `validation_summary`/`my_signals` to `ProblemResource` rather than inventing a new endpoint. The same applies to `AdminProblemResource`. No endpoint is proposed here "for theoretical future use" — e.g., no `GET /problems/{id}/opportunity-score`, since there is no score to serve.

## 19. Frontend / Admin Impact

No change is justified now. The current display (three raw counts, in `ValidationButtons.vue` and `ProblemModerationPanel.vue`) remains correct and complete for this stage. Score badges, "hot opportunity" labels, rankings, leaderboards, or any gamification element are **explicitly not supported by this analysis** — nothing above establishes the evidence or the underlying data needed to make such a display honest. If Stage 2 metrics are added later, the natural home is one additional `<dt>/<dd>` pair in each of the two already-existing components — not a redesign.

## 20. Testing Strategy (for a future Stage 2+, not implemented here)

- Unique-validator aggregation is correct: a user with 3 signal rows counts once in `unique_validators`, not three times.
- Multi-signal depth: a user with 2+ signal types is counted as multi-signal; a user with exactly 1 is not.
- Zero validations: metrics return zero/empty gracefully (extends the already-passing Phase 4C pattern).
- Archived problems: historical validation rows remain queryable for any future metric even after a problem archives (no cascading deletion — unchanged Phase 4C rule).
- Privacy: any new aggregate field/endpoint never leaks `user_id` or individual budgets — extends the already-passing `test_summary_does_not_expose_individual_users` pattern to whatever's added.
- Budget thresholds (if built): the minimum-sample boundary is exact (n below floor shows nothing, n at/above floor shows the stat).
- Recent activity/velocity (if built): a single user's delete-then-recreate cycle does not inflate a "new this week" count beyond 1.
- Category/industry/location segmentation (if built): a segmented count includes only problems in that segment; nationwide (`location_id = null`) problems are handled per whatever policy is decided at that time.

## 21. Deferred Items (explicit list)

Persisted `opportunity_score` (any form); separate `opportunity_scores` table; denormalized validation counters; budget aggregation (mean/median/range) and its public display; velocity/trend metrics and their indexes; category/industry/location-segmented aggregation views; demand-based public sort/filter; any public demand label, badge, "trending" indicator, or ranking/leaderboard; asynchronous opportunity computation; caching of any opportunity metric; `settings`-driven scoring weights; AI-assisted `analyzeOpportunity()`; Builder-derived "unmet demand" concept; any new geographic model or `is_nationwide` distinction.
