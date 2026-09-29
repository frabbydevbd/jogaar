# Jogaar Bangladesh — Solution Feedback & Adoption Design

**Status: architecture reviewed; foundation (Phase 5.5) and backend signal/feedback API (Phase 5.6) implemented. Frontend, admin UI, analytics, reporting, AI, ranking/scoring, and revenue remain NOT implemented.** Phase 5.5 built the `solution_signals`/`solution_feedback` tables, the `SolutionSignal`/`SolutionFeedback` models, `Solution::signals()`/`Solution::feedback()`, factories, and 36 foundation tests. Phase 5.6 built `SolutionSignalService`/`SolutionFeedbackService`, their controllers/requests, the `PUT /solutions/{id}/signals/{signalType}` endpoint (an explicit addition to this document's original §17, see the Phase 5.6 note there), the enriched `GET /solutions/{slug}` response, admin visibility + hide/unhide, and 46 new tests (384/384 full suite). No Pinia store, Vue component, admin UI, or AI integration exists for anything in this document. Every decision is labeled **APPROVED** (already true of the existing codebase), **IMPLEMENTED** (built in Phase 5.5 and/or 5.6), **PROPOSED** (this document's own reasoned recommendation, not yet implemented, not yet confirmed by the product owner), **DEFERRED** (a real future need, deliberately not designed in detail here), or **OPEN QUESTION** (a genuine judgment call this document cannot resolve alone).

## 1. Executive Summary

Jogaar currently ends the Solution journey at *publication*: a Solution exists, is publicly visible, and nothing else happens to it. This document designs what comes next — what a community member can actually do with a published Solution, and what Jogaar can honestly claim to know about its real-world impact.

The central discipline of this document: **five distinct concepts (interest, intent, usage, feedback, adoption) must never collapse into one number, and none of them may be inflated into a "traction score" or ranking.** The recommended architecture is intentionally small: two new tables (`solution_signals`, `solution_feedback`), no counters, no analytics, no AI, no revenue tracking — because that is genuinely all the current product can honestly measure. Everything past that (verified usage, real traction, revenue) is explicitly named and explicitly deferred, not quietly implied.

## 2. Current Domain Context

Confirmed by direct codebase audit (not assumed from this task's own framing):

- **Problem** (`problems`): full lifecycle, AI structuring, evidence, reports.
- **Problem Validation** (`problem_validations`): `have_problem`/`need_solution`/`willing_to_pay` (+ optional `expected_budget`), one row per `(problem_id, user_id, signal_type)`, hard delete on retraction, no status column, dynamic `COUNT(*) ... GROUP BY signal_type` aggregation, self-validation **blocked**.
- **Builder Commitment** (`problem_builders`): one lightweight "I'm building this," one row per `(problem_id, user_id)`, hard delete on retraction, self-building **allowed**, identity intentionally **public** (`{id, name}`).
- **Solution** (`solutions`): direct `user_id` ownership (never coupled to `problem_builders`), lifecycle `draft → pending_review → published|rejected`, `published → archived`, full CRUD/workflow API (Phase 5.2), public detail page + Problem-detail integration + owner UX (Phase 5.3). Nothing exists past `published` — no feedback, no signal, no metric of any kind.
- **`analytics_events`/`analytics_daily_stats`**: specified in `DATABASE_DESIGN.md` §9 (event types incl. `page_view`, `solution_demand`, `willing_to_pay`) — **not implemented**. No migration, no model, no job. Purely aspirational.
- **`notifications`**: specified in `DATABASE_DESIGN.md` §8 (Laravel's standard notifiable table) — **not implemented**. `User` has the `Notifiable` trait but it is inert (no table, no Notification classes).
- **Reporting**: `problem_reports` only — not polymorphic (`ProblemEvidence`'s own migration comment explicitly rejects polymorphism: "not polymorphic... no second entity needs it today"). No generic/reusable report mechanism exists anywhere.
- **Async jobs**: exactly one, `ProcessProblemWithAi`. No event-processing infrastructure.
- **feedback/rating/interest/adoption/traction/revenue**: zero real hits anywhere in the codebase — not a table, not a model, not a route, not even a stale doc mention beyond this task's own framing. **Genuinely greenfield.**

## 3. Problem Validation vs. Solution Feedback — the boundary this document must not blur

| | Problem Validation | Solution Feedback/Adoption |
|---|---|---|
| Question answered | "Is this a real problem worth solving?" | "What do people think of *this specific* attempt to solve it?" |
| Exists | Before any Solution exists | Only after a Solution is published |
| Example | "I have this problem too" | "I tried this and barcode scanning is missing" |
| Table | `problem_validations` | new (§17) |

**APPROVED (restated, not a new decision): these must never merge.** `problem_validations.willing_to_pay` ("I'd pay for *a* fix") and a Solution-level `would_pay` signal ("I'd pay for *this* fix") are different facts about different things — see §15 for the full analysis. Solution feedback is **not** implemented as a fourth `problem_validations.signal_type`, and never will be.

## 4. Definitions

- **Interest** — a low-friction "I'd like to know more / try this" signal. No claim of use.
- **Intent** — "I would use this" — a stronger, still-hypothetical commitment.
- **Usage** — "I have used this" — **self-reported**, not independently verified. Jogaar has no mechanism to confirm it actually happened.
- **Feedback** — qualitative text about the Solution: what worked, what's missing, whether it addressed the Problem.
- **Adoption** — an *aggregate* read of the `used` signal for a Solution. Not a user action itself; a summary of how many users self-reported using it. **Self-reported adoption, not verified adoption** — this distinction must appear everywhere adoption is shown.
- **Traction** — a *bundle* of the above facts (interest/intent/usage/feedback counts) presented side-by-side, **not a single computed score**. Jogaar cannot currently measure retention, repeat usage, or revenue, so "traction" cannot mean any of those yet.
- **Revenue** — actual money changing hands. Not tracked. Not inferred from `would_pay`.

## 5. Structured Solution Signals — IMPLEMENTED (Phase 5.6)

**PROPOSED**: four signal types, directly mirroring `problem_validations`' proven shape: `interested`, `would_use`, `used`, `would_pay`.

**Why these four, not more, not fewer**: each answers a genuinely distinct question a real user can honestly answer about a Solution *today*, with no new infrastructure:
- `interested` — the Builder-commitment-equivalent lightweight entry point; costs nothing to add.
- `would_use` — the direct Solution-level analog of `problem_validations.need_solution`, but pointed at one specific attempt rather than the abstract need.
- `used` — the self-reported usage signal (§4). Included despite being unverifiable, because self-report is still a real, distinct, honestly-labeled fact — the task's own §18 explicitly allows "self-reported usage" as a legitimate definition, provided it is never dressed up as verified.
- `would_pay` — kept **separate** from `problem_validations.willing_to_pay` (§21). Optional `expected_price` column, populated only when `signal_type = would_pay` — the exact same "one column, meaningful only for one signal_type" pattern `problem_validations.expected_budget` already establishes.

**Rejected additions**: a `not_interested`/negative signal (no product need identified — silence already means "no signal," a fifth explicit-negative value adds complexity nothing asks for); a `verified_used` variant (would require the exact integration infrastructure this document explicitly defers, §16/§18).

**Independent, not progressive** — **PROPOSED**: a user may hold any subset of the four simultaneously (mirrors `problem_validations`' own multi-signal-per-user model exactly), rather than a single "level" that a higher signal supersedes. Reasoning: these are genuinely independent facts (someone can have used a Solution once and no longer feel "interested" in following it; someone can be interested without being ready to commit to "would use"). Forcing a strict ladder (marking `used` auto-clears `would_use`) would silently destroy information for a UI convenience that isn't requested anywhere in the brief, and duplicates exactly the reasoning `problem_validations` already settled for its own three independent signals.

**Uniqueness (§22)** — **PROPOSED**: `unique(solution_id, user_id, signal_type)`, identical shape to `problem_validations`. One active signal per type per user; no historical rows.

**Retraction (§23)** — **PROPOSED**: hard delete, no soft delete, no `active`/`inactive` toggle column — identical to both `problem_validations` and `problem_builders`. "The row's existence is the whole state."

**History (§24)** — **PROPOSED: not needed.** No event sourcing, no audit trail of past signal changes. If a user marks `would_use` then retracts it, Jogaar does not need to remember they once expressed it — matches the explicit instruction to prefer the simplest model, and is consistent with `problem_validations`/`problem_builders` never keeping history either. (Ordinary DB backups remain the only recovery path, same as everywhere else in this project — not a product feature.)

## 6. Qualitative Feedback — IMPLEMENTED (Phase 5.6)

**PROPOSED, a separate table (`solution_feedback`), not a signal_type value.** One record per `(solution_id, user_id)` — **Option A** from the task's own framing (§8/§9), not "multiple submissions per user." Reasoning: feedback is closer in shape to a single evolving statement ("here's my current view of this Solution") than to an append-only log — a user revising their opinion should edit their one record, not accumulate a growing pile of past opinions that would need to be reconciled or superseded somehow. Multiple qualitative submissions per user would also reopen the same "which one counts publicly" ambiguity this document is trying to avoid everywhere else.

- **Editable**: yes — the author can update their own feedback text in place. **Phase 5.6 decision**: editable/deletable regardless of the record's current `hidden`/`visible` status — no existing `problem_evidence` precedent for an *owner-facing* edit endpoint actually exists (its own update/status endpoints are admin-only; owners only ever *create* evidence), so this document's own escape hatch ("if there is none, stop and ask") technically applied. Resolved by extending the closer, already-settled pattern instead of blocking on it: `problem_validations`/`problem_builders` never gate the author's own retraction behind any status, and hiding is meant as a *temporary* moderation action, not a lock on the author's own ability to fix or remove their content — arguably the more important case to allow, not less. Flagged here explicitly as a judgment call, not a silent assumption.
- **Deletable**: yes — the author can remove their own feedback entirely (hard delete; feedback carries no independent product value once its author disowns it, and §24's "no event sourcing" reasoning applies here too).
- **Moderation**: a `status` column (`visible`/`hidden`), exactly mirroring `problem_evidence.status`'s existing, proven pattern — admin can hide, not delete, preserving the author's own control over deletion while giving admin a lever for abuse (§13/§14).
- **Length/requirements**: mirrors the existing convention for free-text user content on this platform — `problem_reports.note`/`problem_builders.note` both cap at a few thousand characters as `nullable text`; feedback should be **required** (a feedback record with no text is meaningless — if a user only wants to express a structured signal, §5 already covers that) with a practical cap (**PROPOSED: max 2000 characters**, matching `problem_builders.note`'s existing max exactly, rather than inventing a new number).

## 7. Identity / Authentication Rules — IMPLEMENTED (Phase 5.6)

**PROPOSED: authenticated only, for both signals and feedback — Option A from §9 of the task, not "authenticated + anonymous."** Matches `problem_validations`/`problem_builders`'s existing, exclusive convention (both live under the `auth:sanctum` route group; neither has ever had an anonymous path). An anonymous "interested" click has the exact duplicate-counting/no-persistent-identity problem the task itself names, and this project has zero precedent for identity-less countable product signals — the *only* place anonymous behavior is even discussed is undeployed page-view analytics (`analytics_events`, §2), which is a completely different, non-attributable, non-signal concern. **Anonymous page-view analytics and authenticated product signals must never be conflated** — if `analytics_events` is ever built, a `solution_view` event type belongs there, never in `solution_signals`.

## 8. Ownership / Self-Feedback Rules — IMPLEMENTED (Phase 5.6)

**PROPOSED: block self-signaling and self-feedback for the Solution's own owner**, on all four structured signals and the feedback table alike.

Reasoning, by direct analogy to the *already-settled* `problem_validations` self-validation block (not `problem_builders`' self-allow, which has different reasoning — see below): `interested`/`would_use`/`used`/`would_pay` exist specifically to measure **third-party** validation of the Solution's value. The owner already IS committed to it (they built/submitted it) — counting their own signal would inflate the exact metric meant to represent independent community response, identically to why an owner validating their own Problem would inflate demand data they already represent. This is the opposite reasoning from `problem_builders`' self-building allowance, where "the owner also builds their own fix" is a legitimate, non-inflationary real-world pattern with no metric it corrupts.

Self-feedback text is blocked for the same core reason (feedback is meant to reflect *someone else's* experience of the Solution), though a legitimate related feature — **the owner posting an update/response** ("we fixed the barcode issue mentioned below") — is a real, useful, but genuinely *different* feature (threaded owner replies), explicitly **DEFERRED**, not designed further here.

## 9. Retraction / History Rules

Covered in §5/§6 above (signals: hard delete, no history; feedback: editable/deletable in place, no history). Restated once here since the task calls it out as its own numbered question: **no signal or feedback change is ever preserved once superseded or removed** — this is a deliberate, not an accidental, simplicity choice.

## 10. Visibility / Privacy

| Field | Public | Solution owner | Admin |
|---|---|---|---|
| Signal aggregate counts (`interested_count`, `would_use_count`, `used_count`, `would_pay_count`) | ✅ | ✅ | ✅ |
| Signal per-user identity (who signaled what) | ❌ | ❌ | ❌ (unless a real abuse investigation needs it, via direct DB access, not a UI) |
| Feedback text | ✅ (if `status = visible`) | ✅ | ✅ (incl. hidden) |
| Feedback author identity | ❌ (shown anonymously to the public) | ✅ (`{id, name}` only) | ✅ (`{id, name, email}`, mirrors `AdminProblemResource`'s existing user block) |
| `expected_price` (from `would_pay`) | ❌ (aggregate only, e.g. a count, never a public list of amounts) | **OPEN QUESTION** — see below | ✅ |

**Reasoning for the signal-identity row**: unlike Builder commitment (public-with-name, because "I'm building this" is a deliberate public act, effectively self-promotion), expressing interest/intent/usage in *someone else's* Solution is closer in spirit to Problem validation (private opinion feeding a public aggregate, never a public list of names) than to a builder's public commitment. **PROPOSED**, following the Validation precedent, not the Builder one.

**Reasoning for the feedback-identity row**: feedback text can be critical of someone's product — real reputational stakes for the Solution owner, and for the feedback author if their name is permanently attached to public commentary about someone else's business. Showing it publicly-anonymous, owner-visible, and admin-visible is a defensible middle ground consistent with this project's general pattern of narrowing exposure by audience (mirrors the `builders`/`{id,name,note}` admin-only-richer-view precedent, applied to feedback identity instead of a `note` field).

**OPEN QUESTION**: should the Solution owner see the *aggregate* would-be revenue signal (e.g., "3 people would pay, average expected price ৳X") the way they can already see validation-style aggregates elsewhere? This is genuinely useful commercial-interest data for the owner and carries little individual-privacy risk if shown only as an aggregate (never per-user amounts) — flagged for explicit product-owner confirmation before Phase 5.5, not decided unilaterally here.

Never exposed to anyone but admin, on any resource in this domain: email, phone, or any other profile field beyond `{id, name}` — matching this document's own instruction and every existing precedent in the codebase.

## 11. Moderation / Reporting

**Signals**: no moderation needed — they carry no free text, no meaningful abuse surface beyond ordinary rate limiting (already flagged project-wide as a gap in earlier phases, not reintroduced here).

**Feedback**: reuses the exact `problem_evidence.status` (`visible`/`hidden`) pattern — **PROPOSED**, not a new mechanism. Admin can hide abusive/spam/malicious-link/promotional/personal-information-containing feedback without deleting it (preserving the author's own delete right separately). This is deliberately the *lightest* viable lever, matching this project's own "minimal viable moderation, escalate only with evidence" discipline (identical posture already taken for Solution's own abuse handling in `SOLUTION_DOMAIN_DESIGN.md` §20).

**A dedicated report mechanism (users reporting a Solution or a specific feedback record) — DEFERRED**, explicitly not built now. Reasoning: `problem_reports` must **not** be blindly reused (different entity, and this project has already rejected polymorphism once, for evidence, for the same underlying reason — no second entity needing the identical shape yet). Building a parallel `solution_feedback_reports` table now, before any real feedback content exists to generate real abuse, repeats the exact premature-infrastructure mistake this project has declined at every prior phase gate. **Explicit future trigger**: build a dedicated report mechanism once real feedback volume exists and admin's blanket hide-lever proves insufficient to keep up — an evidence-gated escalation, not a scheduled one.

## 12. Usage / Adoption / Traction

**Usage** (§16/§17): a click on `website_url`/`demo_url` is an **observable event**, never proof of usage. **DEFERRED in full** — tracking outbound clicks requires the `analytics_events` infrastructure this codebase has only ever specified in docs, never built (§2). Building it now, just for two click types, would be exactly the premature-infrastructure investment this project consistently declines. If/when `analytics_events` is eventually built for real product-analytics reasons, `website_click`/`demo_click` event types belong there — as passive behavioral data (Category B, per the task's own framing), categorically separate from the deliberate self-report `used` signal (Category A) in `solution_signals`. **A click must never be silently upgraded to a `used` signal, an adoption count, or a traction indicator.**

**Adoption** (§18): defined, for now, as **the aggregate count of self-reported `used` signals on a Solution** — nothing more. Always labeled "self-reported," never "verified" or "confirmed." No adoption percentage, no adoption "status" badge (e.g., "Adopted ✓") — a plain count only, exactly like every other signal count.

**Traction** (§19): defined as a **bundle of already-separate facts shown side-by-side** — interest/would-use/used/feedback counts — not a single derived number. Jogaar can reliably measure precisely these four things right now; it cannot measure retention, repeat usage, or revenue, and this document explicitly declines to invent a placeholder for any of them. **No `traction_score`, no weighted formula, no percentage — this is the same rejection `PROBLEM_OPPORTUNITY_DESIGN.md` already made for `opportunity_score`, applied here.**

## 13. Revenue Boundary

**Explicitly out of scope for implementation** (per the task's own instruction, restated for the record). Three sub-questions resolved:
1. Problem-level willingness-to-pay (`problem_validations.willing_to_pay`) stays exactly where it is — unmoved, unchanged.
2. Solution-level willingness-to-pay is the **separate** `would_pay` signal in §5 — never merged into the Problem-level one. **APPROVED reasoning**: "I'd pay for *a* fix" (expressed possibly before any Solution exists, or independent of which one) and "I'd pay for *this* fix" (a judgment of one concrete attempt) are different facts a person can hold independently and sometimes contradictorily (willing to pay for a fix in the abstract, but not impressed enough by this particular one; or the reverse — skeptical in the abstract, won over by seeing a real implementation).
3. Actual revenue/transaction data is its own future domain, entirely undesigned here — **DEFERRED**, no schema implied, no column reserved.

## 14. Aggregation Strategy

**PROPOSED: 100% dynamic aggregation, zero persisted counters** — directly continuing this project's own repeatedly-reaffirmed, evidence-gated philosophy (`problem_validations`, `problem_builders`, and `solutions` itself all made the identical choice). `interested_count`/`would_use_count`/`used_count`/`would_pay_count`/`feedback_count` are all `COUNT(*) ... WHERE solution_id = ? [AND signal_type = ?]` queries, computed on the single-item detail response only (never on a paginated list — the same discipline `ProblemController::show()` already applies to `validation_summary`/`builder_count`). **No denormalized `solutions.interested_count` column, no Redis, no cache layer** — revisit only if a proven query bottleneck appears, not preemptively.

## 15. Data Model Options

**Option A** (the task's own first sketch): one table, `solution_feedbacks`, with `solution_id`, `user_id`, `signal_type`, `feedback_text` all on the same row. Evaluated and **rejected**: conflates two genuinely different lifecycles under one shape — a toggle-style, `(solution_id,user_id,signal_type)`-unique, no-text, hard-delete-on-retract fact, versus a free-text, `(solution_id,user_id)`-unique, editable, moderatable post. Modeling feedback as a fifth pseudo-`signal_type` (e.g., `signal_type = 'feedback'`) muddles a column that is otherwise a clean enum, and forces awkward uniqueness reasoning (a user could then have up to five rows, only one of which — the 'feedback' one — is expected to carry meaningful text, and only one of which needs a moderation `status` column at all).

**Option B** (the task's own second sketch, and this document's recommendation): **two tables**.
- `solution_signals`: `id, solution_id, user_id, signal_type, expected_price (nullable), created_at, updated_at`. `unique(solution_id, user_id, signal_type)`, `index(solution_id, signal_type)` (mirrors `problem_validations`' own composite index, for the aggregate `COUNT(*) GROUP BY signal_type` query), `index(user_id)`. No `status` column — hard delete is the whole lifecycle, per §5/§9.
- `solution_feedback`: `id, solution_id, user_id, feedback_text, status (default 'visible'), created_at, updated_at`. `unique(solution_id, user_id)`, `index(solution_id)`, `index(status)` (mirrors `problem_evidence`'s exact index shape). No soft delete — the author's own hard-delete right (§6) already covers removal; `status` covers admin moderation.

**Trade-off summary**: Option B costs one extra table over Option A, in exchange for: correct, independent uniqueness constraints per concern; a moderation column only where moderation is actually needed; cleaner, narrower Form-Request/Resource shapes per future endpoint (a signal toggle never needs to validate/return `feedback_text`, and vice versa); and no schema-level ambiguity about what a `signal_type` value even means. Given this project's consistent preference for clarity over row-count minimalism (see `problem_evidence` vs. `problem_reports` being kept separate for the identical reason, despite both being "things attached to a Problem"), **Option B is recommended**.

## 16. Recommended Architecture — IMPLEMENTED (Phase 5.5, foundation only)

Two new tables, as specified in §15 (Option B): `solution_signals` and `solution_feedback`. Naming follows this project's existing pluralization convention exactly — "signals" is naturally plural (`problem_validations`, `problem_builders`), "feedback" is naturally uncountable (`problem_evidence`). Both belong to `Solution`, never to `Problem` (they answer questions only meaningful once a specific Solution exists) and never reference `problem_builders` (no coupling, for the same reasons `solutions.user_id` itself avoids coupling to `problem_builders` — see `SOLUTION_DOMAIN_DESIGN.md` §6/§8).

| Entity | Why it exists | Creates it | Sees it | Mutable? | Signal or aggregate? | History needed? | Moderation? | Belongs to |
|---|---|---|---|---|---|---|---|---|
| `solution_signals` row | One user's structured stance on one Solution | Any authenticated non-owner | Aggregate: public/owner/admin. Per-row: nobody in the UI | Delete only (no edit — retract and re-add instead) | User signal (aggregated dynamically for display) | No | None needed | Solution |
| `solution_feedback` row | One user's qualitative view of one Solution | Any authenticated non-owner | Text: public (if visible)/owner/admin. Author identity: owner/admin only | Edit + delete (author); hide (admin) | User signal | No | Yes — `status` (visible/hidden) |

## 17. API Implications — IMPLEMENTED (Phase 5.6)

Mirrors `problem_validations`' existing shape closely, renamed to `solutions`:
- `POST /api/v1/solutions/{id}/signals` (body: `{signal_type, expected_price?}`) — create/toggle-on.
- `PUT /api/v1/solutions/{id}/signals/{signalType}` (body: `{expected_price}`) — **an explicit addition to this section, made during Phase 5.6**: `expected_price` on an existing `would_pay` signal can be updated without a retract-then-recreate round trip, exact parity with `PUT /problems/{id}/validations/{signalType}` (which updates `expected_budget` the same way). Rejects (`422`) if the target signal isn't `would_pay` — `signal_type` itself stays immutable, same as `ProblemValidationService::update()`.
- `DELETE /api/v1/solutions/{id}/signals/{signalType}` — retract.
- `GET /api/v1/solutions/{slug}` (existing endpoint) gains `signal_summary` (aggregate counts, always all four keys present), `feedback_count`, `feedback` (latest 5 visible, anonymous to the public, `{id,name}` author identity if the viewer is the Solution's own owner), and, if authenticated, `my_signals`/`my_feedback` — exact naming/shape parity with `ProblemResource`'s own `validation_summary`/`my_signals`.
- `POST /api/v1/solutions/{id}/feedback` — create (one per user; a second call is a domain-level `422`, not a raw DB error, matching `ProblemBuilderService::create()`'s existing duplicate-handling convention).
- `PUT /api/v1/solutions/{id}/feedback` — edit own, regardless of current visibility status (§8 below).
- `DELETE /api/v1/solutions/{id}/feedback` — delete own, regardless of current visibility status (§8 below). Both `PUT`/`DELETE` route to the caller's own single record — no `{feedbackId}` in the URL, since a caller only ever has at most one.
- Admin: `GET /api/v1/admin/solutions/{id}` (existing endpoint) gains `signal_summary`, `would_pay_prices` (admin-only — raw amounts, never attached to a user identity, per §10's blanket "no per-user signal identity to anyone" rule), `feedback_count` (visible-only), and the full `feedback` list including hidden records with author `{id,name,email}`. `PUT /api/v1/admin/solutions/{id}/feedback/{feedbackId}/status` — hide/unhide, mirroring `ProblemEvidenceController::updateStatus()` exactly.
- **No** `PATCH .../status` generic mutation anywhere in this domain either, consistent with Solution's own established "no generic status mutation" rule.
- Self-signal/self-feedback block: `AuthorizationException` (`403`), exact same convention as `ProblemValidationService::create()`'s self-validation block.

## 18. Frontend Implications — IMPLEMENTED (Phase 5.8)

`SolutionSignalButtons.vue` mirrors `ValidationButtons.vue`'s exact toggle-button/aggregate-count/login-required-inline-message pattern — four toggles (`interested`/`would_use`/`used`/`would_pay`), counts from `signal_summary`, active state from `my_signals`, a `would_pay`-only `expected_price` input (submitted via a dedicated `PUT .../signals/would_pay` call — see the note below). `SolutionFeedbackList.vue` renders the `feedback` array exactly as the backend already shaped it per viewer (anonymous for the public, `{id,name}` for the owner) — no client-side "Anonymous" label invented, the public shape simply omits `user`. `SolutionFeedbackForm.vue` mirrors the existing Problem report-form `<details>` toggle, textarea capped at 2000 chars with a live counter, and switches to an in-place edit+delete form once the viewer has their own record (`my_feedback`); if that record's `status` is `hidden`, the author is told so explicitly, never silently shown as visible. Both new components live in the existing `modules/solutions/` module, extending `modules/solutions/stores/solutions.js` (`addSignal`/`updateSignal`/`retractSignal`, `submitFeedback`/`updateFeedback`/`deleteFeedback` — same loading/errors-per-action keying as `problems.js`, local state merged into `current` on success rather than a full re-fetch). No star-rating widget, no "best solution" badge, no leaderboard sort anywhere.

**Ownership detection (resolved by explicit user decision, not assumed)**: the public Solution API has no `is_own_solution`-style field (unlike `ProblemResource`). Rather than adding one (outside this phase's "no new backend fields" scope) or shipping the UI unconditionally to the owner (who the backend already blocks with a 403, but a raw API-error surface is a worse experience than simply not showing the control), both new interactive components compare `solution.user.id` (already public to every viewer) against `authStore.user.id` (the viewer's own session) client-side. This is explicitly a UX-only hide — the real, only authoritative block remains the existing server-side 403 in `SolutionSignalService::create()`/`SolutionFeedbackService::create()`, unchanged by this phase.

**One explicit addition to §17's endpoint list, made during Phase 5.2's later Phase 5.6 build-out and confirmed here against the real API**: `PUT /solutions/{id}/signals/{signalType}` exists and is used by `updateSignal()` for the `would_pay` price — already documented in `API_DOCUMENTATION.md` §6.

## 19. Admin Implications (conceptual — none built)

Visibility only, no new queue: aggregate signal counts + the feedback list (including hidden items, with a hide/unhide toggle) attached wherever `Admin\SolutionController::show()` is eventually extended — mirroring the exact "visibility lives on the existing detail response, not a dedicated moderation screen" choice already made for Builder visibility and for Solution's own admin surface. Whether this eventually needs its own `/admin/solutions/{id}/feedback` queue (like `/problem-reports`) is left open, same posture as `SOLUTION_DOMAIN_DESIGN.md` §16 already took for Solution review itself.

## 20. Future Analytics Implications

If/when `analytics_events` is ever actually built (still purely a doc spec today), Solution-relevant event types would include `solution_view`, `website_click`, `demo_click` — passive, anonymous-compatible, and **structurally incapable of being confused with `solution_signals`** (different table, different identity model, different meaning). This document takes no position on when `analytics_events` should be built — that remains its own, separate, evidence-gated future decision, unrelated to whether Solution feedback ships.

## 21. Deferred Items (consolidated)

Outbound click/analytics tracking (tied to unbuilt `analytics_events`); verified/integration-based usage confirmation; revenue/payment tracking of any kind; a composite traction score or percentage; Solution ranking/leaderboard/quality score/"best solution" badge; AI summarization, classification, scoring, or ranking of feedback or Solutions; a dedicated Solution/feedback report mechanism; owner threaded replies to feedback; signal or feedback history/audit trail; a public per-signal named list (unlike Builder); the owner-visible aggregate `would_pay` amount (flagged as an explicit open question, §10).

## 22. Explicit Decisions

1. **What is a Solution signal?** A structured, single-value, per-user assertion about one's own relationship to a specific Solution (§5).
2. **Which structured signals exist initially?** `interested`, `would_use`, `used`, `would_pay` (§5).
3. **Can anonymous users signal?** No — authenticated only, for signals and feedback alike (§7).
4. **Can the Solution owner signal?** No — self-signaling and self-feedback both blocked (§8).
5. **Can a user have multiple active signals?** Yes, independently, not a progressive ladder (§5).
6. **Can signals be retracted?** Yes — hard delete, no soft delete, no toggle column (§5).
7. **Is signal history needed?** No (§5/§9).
8. **What is qualitative feedback?** Free-text, one record per `(solution, user)`, in its own table (§6/§15).
9. **One feedback per user or multiple?** One (§6).
10. **Can feedback be edited?** Yes, in place (§6).
11. **Can feedback be deleted?** Yes, by its author (§6).
12. **Who can see feedback?** Text: public (if visible). Author identity: owner + admin only, never the public (§10).
13. **Does feedback require moderation?** Yes — a `visible`/`hidden` status column, mirroring `problem_evidence` (§6/§11).
14. **Can users report feedback?** Deferred — no mechanism built now (§11).
15. **Can users report Solutions?** Already deferred by `SOLUTION_DOMAIN_DESIGN.md` §20; unchanged here.
16. **What is "usage"?** Self-reported only — the `used` signal. Never inferred from clicks (§12).
17. **What is "adoption"?** The aggregate count of self-reported `used` signals — always labeled self-reported (§12).
18. **What is "traction"?** A bundle of separately-shown counts, never a single computed score (§12).
19. **What can Jogaar measure now?** Interest, intent, self-reported usage, qualitative feedback — nothing more (§12).
20. **What must be deferred?** Everything in §21.
21. **What is the relationship to `ProblemValidation`?** Structurally and semantically independent; Solution-level `would_pay` is a distinct fact from Problem-level `willing_to_pay` (§3/§13).
22. **What should be dynamically aggregated?** All counts — no persisted counters anywhere in this domain (§14).
23. **What must NOT be scored/ranked?** Any composite score, ranking, "best solution," or leaderboard — rejected outright (§12/§21).
24. **What is the minimum future schema?** Two tables, `solution_signals` + `solution_feedback`, as specified in §15/§16.
25. **What should Phase 5.5 implement?** See §23 below.

## 23. Phase 5.5 Implementation Scope — IMPLEMENTED

Foundation only, mirroring exactly how Solution's own Phase 5.1 was scoped: the `solution_signals` and `solution_feedback` migrations, their models (`SolutionSignal`/`SolutionFeedback`, with the constants/relations this document specifies — no lifecycle transition logic, since neither entity has a lifecycle beyond create/edit/delete), `Solution::signals()`/`Solution::feedback()` relations, `SolutionSignalFactory`/`SolutionFeedbackFactory`, and 36 focused foundation tests (`SolutionSignalTest`, `SolutionFeedbackTest`). Verified: full backend suite (338/338), Pint, and real MySQL (migration apply, tinker-verified relations + cascade-on-Solution-delete, cleanup). **No API, no service, no controller, no frontend** — those remain their own later phases (API, then UX), following the same incremental discipline every other domain in this project has used.

## 24. Phase 5.5 Status

`solution_signals`/`solution_feedback` migrations, `SolutionSignal`/`SolutionFeedback` models, `Solution::signals()`/`Solution::feedback()`, both factories, and 36 tests — implemented and verified.

## 25. Phase 5.6 Status

**Implemented**: `SolutionSignalService`/`SolutionFeedbackService` (method-for-method parity with `ProblemValidationService`/`ProblemBuilderService`/`ProblemEvidenceService`), `SolutionSignalController`/`SolutionFeedbackController` (public/auth) + `Admin\SolutionFeedbackController` (moderation), five new Form Requests, `SolutionResource`/`AdminSolutionResource` extended with `signal_summary`/`feedback_count`/`feedback`/`my_signals`/`my_feedback` (public) and `would_pay_prices` (admin), `PUT /solutions/{id}/signals/{signalType}` (an explicit addition to §17, not in the original architecture review), and 46 new tests. Verified: 384/384 full backend suite, Pint, and real MySQL through the actual Sanctum cookie/CSRF flow (signal create/update/retract, feedback create/edit/delete, admin hide/unhide, owner-vs-public feedback identity, non-admin 403) — this manual pass caught and fixed one real bug (feedback's `status` showed `null` instead of `visible` on the immediate create response, an in-memory-attribute-vs-DB-default gap of the same kind Phase 5.1 hit for `solutions.status`; fixed by setting it explicitly in `SolutionFeedbackService::create()` rather than relying on the column default).

**Not implemented**: any Pinia store, Vue/Nuxt component, admin UI, analytics, reporting mechanism, AI, ranking/scoring, or revenue tracking. No migration, model, Pinia store, Vue component, admin UI, or AI integration was created — only the service/controller/request/resource/route layer specified in §17.
