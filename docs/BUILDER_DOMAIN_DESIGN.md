# Jogaar Bangladesh — Builder / Solution Supply-Side Domain Design

## Phase 5.16 status

**Built** (minimal, explicit-sign-off scope, no new table): a public, read-only builder directory (`GET /api/v1/builders`, `GET /api/v1/builders/{id}`) derived entirely from the existing `users` + `problem_builders` tables — a "builder" is still just a `User` who has at least one `problem_builders` row, exactly as §3 already concluded. List: `{id, name, commitment_count}` (a plain `COUNT(*)`, never a weighted/ranked score). Detail: the same, plus that builder's list of **published-only** problems they've committed to — a commitment on a draft/pending/rejected/archived problem never leaks that problem's existence, consistent with every other public surface. `{id, name}` remains the absolute ceiling of what's ever shown — same posture §7 already established for the per-problem attribution this phase extends, not replaces. Frontend: `pages/builders/index.vue` (paginated list), `pages/builders/[id].vue` (detail), a `Builders` nav link, all read-only.

**Still explicitly NOT built, per this session's own scope decision** — none of this is being decided now, and §3/§7's original reasoning for deferring it still holds:
- A `builders` profile table, or any bio/skills/portfolio/company field.
- A `role=builder` or any "become a builder" registration flow — a Builder is still just a `User` who committed (§3); nothing about that changes here.
- A "verified builder" badge/concept.
- Ranking or "top builders by commitment count" framing — the list is ordered alphabetically by name, a neutral, non-comparative default; this project's own discipline already rejected an analogous inflation-prone metric once (`opportunity_score`, `PROBLEM_OPPORTUNITY_DESIGN.md`), and a "top builders" leaderboard would be the same mistake in a different shape. (Post-review correction: the initial implementation ordered the list by `commitment_count DESC`, which was exactly this mistake in practice even without a displayed rank number — caught in review and fixed to alphabetical before this phase was accepted.)
- Any change to the existing per-problem commitment toggle (`ValidationButtons`-style UI on the Problem detail page) — commitment itself is unchanged.

**Status: architecture review only** (for everything else in this document beyond what's now implemented above and the per-problem commitment work already shipped in Phase 4F). No migrations, models, controllers, services, routes, stores, or UI exist for this document's proposals. Written after re-reading the actual implemented `problems`/`problem_validations`/`problem_evidence`/`problem_reports` schema and code (not the original Phase-0 `DATABASE_DESIGN.md` §5 sketch, which predates every real Problem-domain convention this project has since established), the `User` model (`role` in `user`\|`admin`\|`super_admin` only — no `builder` role exists in code today, despite `DATABASE_DESIGN.md`'s note that one was "reserved" for this phase), and every Problem-related Service/Resource/Controller/Form Request/route built through Phase 4E.

## 1. Current Context

The demand side is fully built: submit → AI-structure → admin-review → publish → community validation (`have_problem`/`need_solution`/`willing_to_pay`) → discovery/search. Nothing on the supply side exists in code — no `builder` role, no `builders`/`builder_projects`/`builder_interests` table, no route, no UI. `PROJECT_ARCHITECTURE.md` §1's own lifecycle diagram (`Real Problem → AI Processing → Structured Problem → Community Validation → Problem Intelligence → Builder Discovery → Solution → Early Users → Feedback`) names this as the next domain. `PROBLEM_OPPORTUNITY_DESIGN.md` §8 already did preliminary analysis of how Builder concepts would interact with demand intelligence — reaffirmed, not redone, here.

## 2. Domain Goal

Let a user signal, attributably, that they are building a solution to a published Problem — the minimum supply-side counterpart to the demand-side signals Phase 4C already shipped — without yet building the Solution/Product entity itself, a Builder profile, or any scoring/ranking/matching intelligence.

## 3. Builder Definition

**A Builder is not a separate entity — it's the existing `User` model, unmodified, taking a specific action.** No `role=builder` is added, and no `builders` profile table (bio/skills/company/portfolio, as the old Phase-0 sketch proposed) is created in this phase.

Reasoning: exactly the same reasoning already applied to "who can validate" in Phase 4C — a validator isn't a special kind of `User`, they're just an authenticated `User` who created a `problem_validations` row. Introducing a role or a profile table before there's a concrete feature that needs one (a public builder directory, a portfolio page, skill-based matching) would be adding structure with no consumer — the exact anti-pattern this project has consistently avoided (`opportunity_score`, `is_featured`, `duplicate_of_id` were all deferred the same way in Phase 4B/4D for the same reason). If a real need for a richer profile emerges later (Solution-phase, §13), that's an additive, non-breaking table to add then — nothing about today's recommendation blocks it.

## 4. Problem ↔ Builder Relationship

- **One user, many problems**: yes, unrestricted — a prolific builder committing to several problems is a normal, healthy usage pattern, not something to prevent.
- **One problem, many builders**: yes, unrestricted — independent or competing builders on the same problem is realistic and shouldn't be blocked.
- **Unique per `(problem_id, user_id)`**: yes. Unlike `problem_validations`, there is only one possible signal here ("I'm building this"), not three — so the unique key is just the pair, no third `signal_type`-style column needed.
- **Retraction**: allowed, freely, no cooldown.
- **Hard-delete vs. retained**: **hard delete**, exactly the precedent `problem_validations` already established (`PROBLEM_VALIDATION_DESIGN.md` §5) — a retracted commitment is removed outright, no status flag, no history table, because nothing in this domain currently needs to answer "what did this user's commitment look like at time T," only "is it active right now."
- **Status field**: **none.** The row's mere existence *is* the state — matching `problem_validations`' own "no unnecessary status column" conclusion, applied identically here since there's exactly one state to represent (committed) and one way to leave it (delete the row).
- **`started_at`**: not needed as a separate column — `created_at` already means exactly that; a second column would duplicate it for no reason.

## 5. Builder Commitment Model (minimum useful, no state machine)

**Recommendation: a single lightweight "I'm building this" commitment — no `interested`/`planning`/`building`/`launched` state machine.** The task's own product-flow diagram names those as *conceptual* stages, but nothing in the current product surface (no Solution entity, no progress tracking, no milestones) gives a state machine anything to attach to yet — a `status` column with four values and no code path that ever transitions between three of them would be exactly the kind of premature structure this project has repeatedly rejected (e.g. `problem_validations`' own rejection of a status column, `PROBLEM_OPPORTUNITY_DESIGN.md`'s rejection of a persisted score before there was a validated formula). One boolean-shaped fact (a row exists, or it doesn't) is the whole model needed for this phase. If a real need for intermediate states appears once a Solution entity exists (§13), that's the natural, later trigger to reconsider — not now.

An optional `note` (free text, e.g. "building an MVP, will share progress soon") is worth keeping — it's the one piece of the old Phase-0 `builder_interests` sketch that's still clearly useful and costs nothing extra (already-designed, zero controversy).

## 6. Self-Building Decision

**Allowed — a problem's own owner may commit as a builder on their own problem, with no special-cased behavior.** This is a deliberate, important point of difference from `problem_validations`' self-validation block, and the reasoning matters: self-validation is blocked because it would artificially inflate a *demand* count that's specifically supposed to measure *third-party* interest — the owner already IS the demand (their `raw_submission` already establishes that), so counting them again would double-count the one fact the platform already has for free (`PROBLEM_VALIDATION_DESIGN.md` §9). **Building has no equivalent inflation risk** — "the owner decided to build their own solution" doesn't corrupt any aggregate the platform relies on, and is in fact one of the most common, legitimate real-world patterns this platform exists to surface ("I had this problem myself, so I built the fix"). Blocking it would be enforcing a rule copied from a different domain for a reason that doesn't apply here.

## 7. Visibility & Privacy

**Different privacy posture than validations, deliberately.** `problem_validations` keeps individual records fully private (only aggregate counts are ever public) because a validator has no reason to want their identity linked to "I have this problem" — there's no upside to being named, and real downside (it's a mildly personal admission). A **builder is different**: the entire point of committing is to be *seen* — `PROJECT_ARCHITECTURE.md` §1 literally names "Builder Discovery" as this platform's purpose, which requires builders to be discoverable, not anonymous. An entirely anonymous "3 people are building this" with no way to ever learn who would defeat the feature's own reason for existing.

**Recommendation**: show the committed builder's **name** (not a full profile — there is no profile, §3) attributed to the specific problem they committed to, exactly the same attribution pattern already used for `problem_evidence` (`ProblemEvidenceResource` already exposes `user: {id, name}`). This is narrower than a public builder directory (a standalone, browsable, cross-problem index of builders) — which is **explicitly not recommended** in this phase, matching the task's own instruction, since nothing here needs "browse all builders," only "who's building *this*." A user who wants out simply retracts (§4) — that's the privacy escape hatch, not anonymity by default.

**Public, per problem**: `builder_count` (int), a small list of `{id, name}`. **Implementation note (4F.3)**: the shape actually shipped is even tighter than this document's original proposal — no `note`, no `created_at` — per the implementation task's own explicit tightening ("do NOT expose builder notes... timestamps unless genuinely needed"). Kept here as the record of what was decided; `note` stays admin/builder-only for now, not a redesign of the underlying table. **Never public**: nothing else — there's no private field on this table to accidentally expose (no budget, no email).

## 8. Database Proposal

### `problem_builders` — the only new table

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `problem_id` | bigint FK→problems.id, `cascadeOnDelete` | index (leftmost column of the unique composite below already serves single-column lookups) |
| `user_id` | bigint FK→users.id | own index — supports a future "my commitments" query the same way `problem_validations.user_id` does |
| `note` | text, nullable | optional context, editable in place (no need to retract+recommit just to change it) |
| `created_at` / `updated_at` | timestamp | `updated_at` matters if `note` is ever edited |

**Unique**: `(problem_id, user_id)` — one commitment per user per problem, no third dimension (unlike `problem_validations`, there's only one signal type here).
**No status column** — the row's existence is the state (§5).
**Delete behavior**: hard delete on retraction, no soft delete, no history table (§4).
**Naming note**: this deviates from the original Phase-0 `builder_interests` name (`DATABASE_DESIGN.md` §5) to match the naming convention every real Problem-child table built since has actually used (`problem_evidence`, `problem_reports`, `problem_validations`) — a consistency refinement, the same kind already made repeatedly when implementation caught up to the old sketch (Phase 4B/4C/4D/4E each did this at least once).

### Existing tables that must **NOT** change

- **`users`**: no new `role` value, no new column. Confirmed in code: only `user`/`admin`/`super_admin` exist today; this phase adds none.
- **`problems`**: no new column. Specifically, **no denormalized `builder_count`/`is_being_built` counter** — the same "dynamic aggregation over denormalized counters" discipline already established for validation counts (`PROBLEM_VALIDATION_DESIGN.md` §11, reaffirmed in `PROBLEM_OPPORTUNITY_DESIGN.md` §12) applies identically here: a `COUNT(*) WHERE problem_id = ?` against an indexed column is cheap and always-correct; a cached counter is complexity this project has consistently rejected until proven necessary.
- **`problem_validations`**: untouched — stays demand-side only, no builder-related column ever added to it (§9 discusses why these stay separate concepts).

## 9. API Proposal (shape only — not implemented)

Following the same `Controller → Form Request → Service → Model → Resource` pattern as every other Problem-child feature:

**Embedded on the existing public `GET /problems/{slug}` detail response** (`ProblemResource`, single-item only — never on the paginated list, matching the exact discipline already applied to `evidence`/`validation_summary`/`my_signals`):
- `builder_count` (int)
- `builders`: `[{id, name}]` (tightened at implementation time from `{user: {id, name}, note, created_at}` — see §7's implementation note)
- `am_building` (bool, viewer-relative, present only when authenticated — same pattern as `my_signals`/`is_own_problem`)

**Authenticated, mutating** (same published-only + auth conventions as `problem_validations`):
```
POST   /api/v1/problems/{id}/builders     body: {note?}
DELETE /api/v1/problems/{id}/builders     retract — idempotent, same convention as validations
```
No `PUT` in this first cut — editing a `note` is low-stakes enough that retract-then-recommit is an acceptable substitute for v1; a dedicated update endpoint is a trivial, low-priority future addition, not blocking.

**No new "my commitments" endpoint** — same reasoning already applied to deferring `GET /my/validations` (`PROBLEM_VALIDATION_DESIGN.md` §14): the one load-bearing need (does the viewer already have a commitment on *this* problem) is covered by `am_building`; a cross-problem listing is a nice-to-have with no identified consumer yet.

**Admin**: extend the existing `AdminProblemResource` with the same `builder_count`/`builders` fields (zero new endpoint — it's already attached the same way `validation_summary` was in Phase 4C/4D). No dedicated admin removal endpoint in this phase — see §12.

## 10. Frontend Proposal (not implemented)

**Problem detail page** (`pages/problems/[slug].vue`): one more small section, in the same place `ValidationButtons.vue` already lives — a single toggle button (`I'm building this` / `You're building this`, driven by `am_building`), plus the builder count and the attributed name list, using the exact same store-owns-the-fetch pattern already established (`useProblemsStore()` gains `commitToBuild()`/`retractBuildCommitment()`, no new store — directly parallel to how `validate()`/`retractValidation()` were added in Phase 4C, not a new `problemBuilderStore`). No redesign of the existing page.

**`/account/building`**: **not recommended for v1** — same reasoning as deferring a cross-problem "my validations" page: with `am_building` already surfaced per-problem, there's no identified need yet for a dedicated cross-problem view. A trivial, independent addition later (a `WHERE user_id = ?` query against the already-indexed column) if real usage shows people want it.

## 11. Admin Proposal (not implemented)

**Read-only visibility only — ✅ implemented (Phase 4F.4).** The same `builder_count`/`builders` data already embedded via `AdminProblemResource` (§9), richer than the public shape by exactly one field (`note`) — a new `ProblemBuilders.vue` component (mirroring `ProblemReportsList.vue`'s existing shape exactly, since builders is a *list* of records like evidence/reports, not a single aggregate like `validation_summary`), no new store action beyond what fetching the existing detail already returns. **`note` was judged appropriate for admin-only visibility** on the precedent already set by `ProblemReportResource.note` (admin-only, moderation-relevant free text) — not a new privacy decision, an application of one already made.

**No admin builder-removal action, no builder list/queue page, no builder moderation module** — confirmed still true after 4F.4: no concrete abuse case has been observed yet to justify one (§12), matching the same evidentiary bar already applied to deferring a validation-removal admin action in Phase 4C. If real abuse is observed later, a single, narrow "admin removes one commitment" capability is the small, self-contained addition to make then — not a reason to build a module now.

**Deviation found and reported, not silently resolved**: the 4F.4 implementation task asked for bilingual (English + Bangla) admin labels. The actual admin app has no i18n library installed and every existing string in every admin component (including the file this feature sits beside, `ProblemModerationPanel.vue`) is plain hardcoded English — a deliberate, already-documented decision (`ADMIN_MODULES.md`: "English-only for now, bn-ready later"). Wiring up `vue-i18n` in the admin app to satisfy the bn/en request would be a new package plus a new cross-cutting pattern, exactly what that task's own constraints (no new packages, preserve existing i18n conventions, do not refactor unrelated code) rule out. `ProblemBuilders.vue` was built plain-English, matching every sibling component it sits next to. The requested Bangla strings ("নির্মাতারা" / "নির্মাতা" / "মোট নির্মাতা" / "এখনো কোনো নির্মাতা নেই") are recorded here, ready to use once admin i18n is approved as its own initiative.

## 12. Abuse & Integrity

Reused, unchanged, from the existing demand-side protections: authentication required, inactive-user lockout (already free, enforced at login), published-only requirement, standard throttling.

- **Duplicate commitments**: the unique `(problem_id, user_id)` constraint is the final backstop, with a friendly pre-check in the service (same pattern as `ProblemValidationService`/`ProblemReportService`).
- **Self-validation interaction**: none — the two domains don't interact; self-building is explicitly *allowed* (§6), the opposite rule from self-validation, for a clearly different reason.
- **Spam / mass commitment**: lower risk than validation spam specifically *because* commitments are attributed, not anonymous (§7) — a user mass-committing to many problems is visible, attributable, and self-correcting via ordinary social/reputation pressure, unlike anonymous demand-signal inflation. No special rate limit beyond standard throttling is recommended.
- **Retract/recommit cycling**: allowed freely; nothing in this table (no counters, no velocity metric) is sensitive to it the way a future validation-velocity feature would be (`PROBLEM_OPPORTUNITY_DESIGN.md` §14's caution doesn't apply here — there's no derived metric to game).
- **Unpublished/archived problems**: blocked the same way validations are — commitments only accepted on `published` problems.
- **Problem soft-deletion**: a non-issue *by construction* — a problem can only be soft-deleted while still `draft` (`ProblemService::deleteOwn()`), and a draft can never have builder commitments (published-only requirement) — so a soft-deleted problem and an existing commitment can never coexist. No special handling needed.
- **Builder/user deletion**: doesn't occur in this system (users are deactivated, never hard-deleted) — no orphan-row scenario to design for.
- **Admin moderation**: read-only for now (§11); a removal capability is deferred pending an actual observed case, not built speculatively.

## 13. Analytics / Intelligence Boundary — explicitly NOT built here

No opportunity score, no builder score, no demand score, no combined/blended ranking formula, no trend score, no AI builder-matching, no AI opportunity ranking. Builder activity (`problem_builders` rows) remains raw, deterministic, queryable data — exactly parallel to how `problem_validations` remained raw data through Phases 4C–4E. `PROBLEM_OPPORTUNITY_DESIGN.md` §8 already reasoned through how a *future* intelligence layer would consume both demand and supply signals **without merging them**: a problem with an active builder commitment arguably represents *less* remaining opportunity for a *new* builder, not more — a future "unmet demand" concept would need both `problem_validations` (demand) and `problem_builders` (supply-side coverage) as two separate inputs it reads, never fields that get written into each other or blended into one column now. Nothing in this document's proposed schema blocks that future work — `problem_builders` is a plain, queryable table like every other Problem-child table, exactly the shape a later analytics/AI phase would want to read.

## 14. Solution Domain Boundary

**Option A — Builder commitment only — is recommended for this phase.** Evaluated against B (commitment + Solution entity) and C (profile + commitment + Solution entity):

- **Why not B or C now**: a Solution entity needs its own real design work — a lifecycle (§ below), collaboration semantics (can multiple builders share one Solution?), and problem-cardinality questions (can one Solution address several Problems?) — none of which this phase has evidence to answer well. Bundling it in now would repeat the exact mistake this project has avoided at every prior phase gate (Phase 4B deliberately shipped Problem Core without Opportunity Score infrastructure; Phase 4C shipped Validation without Solution; each phase added exactly one load-bearing concept). A Builder profile (Option C's third piece) has the same "no current consumer" problem already resolved in §3.
- **What A unblocks**: the entire supply-side signal — "someone is building this" — end to end, publicly visible, attributable, retractable, with zero speculative structure. This is the same-sized increment Phase 4C's `problem_validations` was for the demand side, and should be implemented, verified, and lived with before the next layer is designed — exactly the incremental discipline this project has followed at every step so far.

### Future Solution Lifecycle — preliminary boundary only, not decided

The task's own suggested `draft → building → testing → launched → archived` sequence is a plausible *hypothesis*, not a validated design — the same caution `PROBLEM_OPPORTUNITY_DESIGN.md` already applied to inventing states/scores without evidence applies here too. Boundary questions worth naming now, deliberately left open for the Solution phase's *own* dedicated architecture review:
- One builder creating multiple Solutions: plausible, no reason to prevent.
- Multiple builders collaborating on one Solution: realistic eventually (co-founders), would need its own pivot table if/when built — not decided here.
- One Solution addressing multiple Problems: plausible but adds real many-to-many complexity with no current evidence of need; the simpler default (one primary `problem_id` FK per Solution, matching the "single FK, not many-to-many" precedent already used for Problem's own category/industry/location, `PROBLEM_DOMAIN_DESIGN.md` §6) is the more defensible starting point *if and when* this is designed — not decided here.
- A Solution belonging directly to a Problem: yes, the natural default per the point above — again, a future decision, named here only as the likely direction.
- A Problem archiving mid-Solution-lifecycle: no cascading side effect — matches the same "existing rows are left alone, only new actions become unavailable" pattern already established for validations against an archived problem (`PROBLEM_VALIDATION_DESIGN.md` §5/§10).

None of this is decided by this document — it exists only so the eventual Solution-phase review starts from named questions instead of a blank page.

## 15. Deferred Features (explicit list)

Builder profile table (bio/skills/company/portfolio); `role=builder`; interested/planning/building/launched state machine; commitment history/audit trail; `PUT` to edit a commitment's note; a public, cross-problem builder directory; an account-level `/account/building` page; admin builder-removal action, list, queue, or moderation module; the entire Solution/`builder_projects` entity and its lifecycle; any opportunity/builder/demand/trend score or ranking formula; AI builder-matching or AI opportunity ranking; Redis, queues, repositories, DTOs, Actions, CQRS, event sourcing, a separate Builder authentication system.

## 16. Implementation Roadmap (sequence only, not started)

- **4F.1 — Builder relationship foundation — ✅ implemented.** `problem_builders` migration, `ProblemBuilder` model, `problem->builders()` relation. Deviation from this document's own "expected candidate": no `user->builtProblems()` relation was added — inspection at implementation time found `User` has zero inverse relations for *any* child table in this codebase (not even `problems()`), so adding one here would have been the first exception to an otherwise consistent, deliberate pattern, for a feature with no consumer yet.
- **4F.2 — Builder commitment API — ✅ implemented.** `ProblemBuilderService` (create/retract, published-only + self-building-allowed + duplicate-guard logic), `StoreProblemBuilderRequest` (`note`, nullable, max 2000 — matching `problem_reports.note`'s established cap, resolving Open Question 1 below), `ProblemBuilderController`, the two routes (`POST`/`DELETE /problems/{id}/builders`). No `ProblemBuilderResource` was created — the commit response is a small flat array (`problem_id`, `note`, `created_at`), matching how `problem_validations`' own endpoints skip a dedicated Resource too. Verified against real MySQL (unique constraint, FK integrity, 401/404/422 behavior) in addition to the automated suite.
- **4F.3 — Public Builder UX — ✅ implemented.** Embedded `builder_count`/`builders`/`am_building` on `ProblemResource` (detail-only, same discipline as `validation_summary`); new `BuilderCommitment.vue` (shown regardless of `is_own_problem` — self-building is allowed, the opposite gating from `ValidationButtons.vue`); `useProblemsStore()` gained `commitToBuild()`/`retractBuildCommitment()`. **A pre-existing, cross-cutting bug was found and fixed while verifying this against a real authenticated SSR request**: Sanctum's stateful-request detection needs an `Origin`/`Referer` header, not just a forwarded cookie, and `useApi.js`'s SSR branch was never sending one — meaning `is_own_problem`/`my_signals` (Phase 4C) and now `am_building` all silently resolved as guest on first paint for a logged-in user, for every problem page, since before this phase. Fixed in `useApi.js` (self-supplied `Origin: config.public.siteUrl`) and documented in `PROJECT_ARCHITECTURE.md` §5.4 — not a redesign, a two-line correction to the one file this flow already went through.
- **4F.4 — Admin read-only visibility — ✅ implemented.** `ProblemBuilderService::listAdmin()` (`{id, name, note}`, one eager-loaded query, no N+1), embedded on `AdminProblemResource`, shown via new `ProblemBuilders.vue`. No admin action of any kind — visibility only.
- **Deferred, not scheduled**: `/account/building`, `PUT` note editing, admin removal action — each a small, independent, later addition once evidenced (§15).

## 17. Open Questions

1. Should a builder's `note` have a length cap or basic content moderation, given it's public and attributed (unlike a validator's data, which is never shown)? Not resolved here — a small, bounded decision for 4F.2.
2. Should `builders` on the public response ever need its own pagination (a problem with an unusually large number of committed builders)? Not evidenced as a real scenario yet — flagged, not solved.
3. Exactly how the future Solution entity's problem-cardinality and collaboration model should work (§14) — explicitly left to that phase's own review.

## 18. Final Recommendation

**The architecture is ready for implementation, scoped narrowly to Option A (§14) and the roadmap in §16.** Implement **4F.1 and 4F.2 first** (the `problem_builders` table + the commit/retract API) — this is the one load-bearing piece everything else in this document depends on, sized the same as every previous phase's first increment (`problem_validations` before its UI, `problem_evidence` before its admin panel). 4F.3 (public UX) and 4F.4 (admin visibility) follow immediately after and are low-risk, additive, and independently verifiable once 4F.1/4F.2 exist. Nothing beyond that — Solution, Builder profiles, any scoring, any AI matching — should be started until this narrow slice has shipped and been lived with, matching the incremental discipline every prior phase in this project has followed.
