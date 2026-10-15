# Jogaar Bangladesh — Solution Domain Design

**Status: architecture reviewed; foundation (Phase 5.1), backend CRUD/workflow API (Phase 5.2), and public Nuxt UX (Phase 5.3) implemented. Admin UI, AI, feedback, collaboration, search, analytics, and traction remain NOT implemented.** Phase 5.1 built the `solutions` table, the `Solution` model, `Problem::solutions(): HasMany`, and the lifecycle status vocabulary. Phase 5.2 built the full backend API — `SolutionService`, `SolutionController`/`MySolutionController`/`Admin\SolutionController`, `Store`/`UpdateSolutionRequest`, `SolutionResource`/`OwnSolutionResource`/`AdminSolutionResource`, and routes. Phase 5.3 built the public frontend — `/solutions/[slug]`, a "Solutions" section + creation form on the Problem detail page, `/account/solutions/{index,[id]}`, `modules/solutions/{stores,components}`, and the small additive backend change needed to expose published Solutions on Problem detail. No admin UI, Vue-admin component, AI, feedback, or search exists yet. Every decision below is explicitly labeled **APPROVED** (already true of the existing codebase), **IMPLEMENTED** (built in Phase 5.1/5.2/5.3), **PROPOSED** (this document's own reasoned recommendation, not yet implemented), **DEFERRED** (a real future need, deliberately not designed in detail here), or **OPEN QUESTION** (a genuine judgment call). Written after grepping the actual codebase for solution-like terminology (§3) and re-reading `BUILDER_DOMAIN_DESIGN.md`, `PROBLEM_DOMAIN_DESIGN.md`, `PROBLEM_OPPORTUNITY_DESIGN.md`, `PROBLEM_DISCOVERY_DESIGN.md`, `DATABASE_DESIGN.md`, and every currently-implemented Problem/Builder model, service, controller, resource, and frontend component.

**Phase 5.1 update**: §10's lifecycle question — light (`draft→published→archived`) vs. heavy (Problem-mirroring, with `pending_review`/`rejected`) — was left as this document's primary open question. The Phase 5.1 task explicitly resolved it: **the heavier, Problem-mirroring lifecycle is approved** (`draft → pending_review → published|rejected`, `published → archived`). §10/§24/§26 below are updated accordingly; the vocabulary was implemented as model constants in Phase 5.1, with no transition logic yet.

**Phase 5.2 update**: the full transition logic is now implemented — `SolutionService::submitForReview()/publish()/reject()/archive()`, each a single-purpose method rather than one whitelist-validated generic transition (a deliberate divergence from `ProblemService::transitionStatus()`, per Phase 5.2's own explicit "no generic status mutation" instruction — see §10/§16/§17 below, updated accordingly). This also resolved §16's remaining open point: admin gates `pending_review → published|rejected` via three separate endpoints (`POST /admin/solutions/{id}/publish|reject|archive`), no dedicated admin queue/page built yet (visibility is via the existing `GET /admin/solutions`/`GET /admin/solutions/{id}` list/detail only).

**Phase 5.3 update**: the public UX proposed in §15/§21/§22 is now built — see those sections and §11's new implementation note below for what changed versus what was originally proposed. Two notable discoveries made during this phase's codebase audit, not introduced by it: (a) `LOCALIZATION.md` §3 documents a `localized(field, item)` bilingual-content-selection helper that does not actually exist anywhere in the codebase — the existing `/problems/[slug]` page shows `.title`/`.description` unconditionally, with no locale-based switching at all, despite `problems.title_bn`/`description_bn` existing on every Problem. Phase 5.3 did not touch or fix the Problem page (out of this phase's scope) but did implement real per-locale switching for Solution's own public pages (an inline `computed`, not a new shared composable/mechanism, per this phase's explicit instruction) — Solution is, as of this phase, bilingual where Problem's own detail page still is not. (b) The public/owner `problem` object nested inside a Solution response (`SolutionResource`/`OwnSolutionResource`, built in Phase 5.2) only carries `{id, slug, title}` — no `title_bn` — so the Solution detail page's "Related Problem" link cannot show a localized Problem title even in `bn` locale; per this phase's explicit "do not modify the backend merely to make the frontend easier" instruction, this was left as-is and is documented here, not fixed.

## 1. Purpose

Define what "Solution" means in Jogaar, whether and how it relates to `problems` and `problem_builders`, and the minimum schema/API/UX boundary a future implementation phase should build — without building any of it now.

## 2. Current Product Context

Implemented lifecycle, in order: Problem submission → AI structuring (advisory only, never auto-published) → admin review → publish → community validation (`problem_validations`: `have_problem`/`need_solution`/`willing_to_pay`) → discovery/search → builder commitment (`problem_builders`: "I'm building this"). Nothing past builder commitment exists. `PROJECT_ARCHITECTURE.md` §1's own lifecycle diagram names `Solution → Early Users → Feedback` as the next stages — this document is the design review for the first of those.

## 3. Codebase Discovery — No Existing Solution Concept

A direct grep across `backend/app`, `backend/database`, `backend/routes`, `frontend/app`, and `admin/src` for `solution|solve|founder|startup|launch|proposal|demo|repository_url|traction|revenue` (plus the full term list from the task) found **no existing Solution-like entity, model, table, or code path anywhere.** Every match was one of: (a) `problem_validations.signal_type = 'need_solution'` — a *demand-side* signal ("I need a solution"), semantically unrelated to a supply-side Solution artifact; (b) `resolveSlug()`/`resolveCategoryIds()`/`resolver` — the generic verb "resolve," not the noun "Solution"; (c) `problem_reports.resolved_by`/`resolved_at` — report-moderation resolution, unrelated; (d) a single leftover comment in `routes/api_v1.php` naming "Solutions" as a future module, never built; (e) a comment in the `problems` migration referencing the *deferred, never-added* `solution_demand_count` column name from the original Phase-0 sketch. **Explicit conclusion: there is nothing to reuse or conflict with. Solution is a genuinely new domain concept.**

## 4. Definition of Solution

**PROPOSED**: A Solution is **a builder's own structured description of an approach intended to address a specific, published Problem** — a piece of authored content (title, description, optional links), not a verified, launched, or successful product. It may describe an idea still being built, something already live, or anything in between; the platform does not currently distinguish those maturity levels beyond a simple `draft`/`published`/`archived` lifecycle (§9) that tracks *visibility*, not *completion*.

This lands closest to option (A) from the task's own framing (a proposal/description), deliberately **not** (C) "a launched product" — requiring a live, working product before a Solution can even be submitted would block the exact people the platform most wants to surface early (someone who has just started building, mirroring how `problem_builders` itself was designed as a low-friction *intent* signal, not proof of completion). This mirrors the same "preserve raw intent, don't demand proof-of-maturity up front" philosophy already applied to Problem itself (a raw, unstructured submission is fully valid from day one). **Not** (E) "any of the above depending on lifecycle state" as a formal, multi-value concept — the Solution's own status column already expresses "is this currently visible," and inventing a second, separate "maturity stage" dimension (idea/building/launched) on top of that is exactly the kind of premature state machine this document repeatedly declines to build without evidence (§9, §14).

**Current requirement**: a description + optional links, owned by one user, tied to one Problem. **Future possibility**: richer maturity signals, once real usage shows they're needed (§25). **Deferred scope**: proof of launch, verified traction, "solved" confirmation (§14, §24).

## 5. Problem ↔ Solution Relationship

**PROPOSED: One Problem → Many Solutions (1:N).** `solutions.problem_id` is a single required FK; there is no reverse many-to-many. Directly evidenced by the task's own example (a "Facebook/WhatsApp order management" problem plausibly has a SaaS product, a WhatsApp bot, a POS integration, and a managed service as four *independently valid* solutions) — the platform must not assume there is exactly one correct fix. The rejected alternatives: *many Problems → one Solution* conflates distinct problems under one artifact with no evidenced need; *many-to-many* (one Solution addressing several Problems) adds real schema complexity (a pivot table) for a genuinely rare case with zero current evidence — if it ever matters, a builder can submit the same solution content against each relevant Problem, or a many-to-many pivot can be added later without touching anything this document proposes now.

This directly answers the task's own §3 framing question: the correct shape is
```
Problem
  ├── Validations
  ├── Builders
  └── Solutions
```
not `Problem → Builder → Solution`. Solution does **not** nest under (or reference) a builder commitment record — see §6.

## 6. Builder ↔ Solution Relationship — the central decision

**PROPOSED, worked through against all seven scenarios named in the task**:

| Scenario | Allowed? |
|---|---|
| 1. Commits, never submits a Solution | Yes — no consequence, no obligation created |
| 2. Commits, later submits a Solution | Yes — the expected, common path |
| 3. Submits a Solution without ever committing | **Yes** |
| 4. Two different builders each commit and each create a different Solution | Yes — directly supports §5's 1:N cardinality |
| 5. Two builders want to collaborate on one Solution | **No** — deferred (§17) |
| 6. Retracts the builder commitment after already submitting a Solution | **The Solution is completely unaffected** |
| 7. Solution submitted by a user who was never a Builder at all | **Yes** |

**Conclusion: `problem_builders` is an optional, structurally independent intent signal — not a prerequisite for Solution submission, not the ownership source, and not enforced via any foreign key or business rule against Solution.** The two records are *product-related* (the same person often does both, in sequence) but never *structurally coupled*. Scenario 6 is the decisive case: `problem_builders` rows are hard-deleted on retraction with no cooldown and no history (`BUILDER_DOMAIN_DESIGN.md` §4/§5, already shipped, already relied upon) — if Solution ownership were derived from or foreign-keyed to that row, retracting an intent signal would either orphan or cascade-delete a real, possibly-valuable Solution. Solution ownership must instead reference something stable: the `User` directly (§8/§14 below), never the commitment record.

A future, purely additive UX enrichment (not a schema dependency) is possible: a Solution's own page could note "this builder also committed to this problem" by querying `problem_builders` for a matching `(problem_id, user_id)` pair at read time — a plain query, not a foreign key, and not designed further here.

## 7. Ownership Model

**PROPOSED**: One owner per Solution, via `solutions.user_id` (a direct `User` FK) — **not `owner_id`**. The task's own prompt used "owner_id" throughout, but every single existing table in this schema (`problems`, `problem_evidence`, `problem_reports`, `problem_validations`, `problem_builders`) names its creator/owner column `user_id`, with zero exceptions. Naming it `owner_id` here would be the first inconsistency in an otherwise uniform convention, for no functional reason — corrected to `user_id` to match. No multiple collaborators, no team membership, no role check beyond "authenticated" — see §17 for why collaboration is explicitly not built now.

## 8. Solution ↔ Problem-Builder Reference — explicit option analysis

The task asks this as its own critical question (§21); the answer follows directly from §6:

| Option | Verdict | Consequence |
|---|---|---|
| `user_id` (direct `User` FK) | **PROPOSED — chosen** | Stable, independent of any commitment's lifecycle, survives retraction untouched, matches every existing table's own convention |
| `builder_id` | Rejected | No `builders` profile table exists (`BUILDER_DOMAIN_DESIGN.md` §3) — nothing for this to reference |
| `problem_builder_id` (FK to the commitment row) | Rejected | Couples Solution's core identity to a row that is *designed to be freely, frequently, permanently hard-deleted with no history* (§6, scenario 6) — `nullOnDelete` would leave an orphaned, ownerless Solution; `cascadeOnDelete` would destroy a real Solution because of an unrelated retraction. Both are clearly wrong. |

## 9. Solution Cardinality (per user)

**PROPOSED**: no unique constraint on `(problem_id, user_id)`. A single builder proposing two different approaches to the same problem (e.g., a pivot, or two genuinely different solutions) is not prevented — consistent with §5's own "don't assume one correct answer" reasoning, applied at the per-user level too.

## 10. Lifecycle

**APPROVED (Phase 5.1 — resolved by explicit product-owner decision):** `draft → pending_review → published | rejected`, `published → archived` — the same shape as Problem's own lifecycle, not the lighter `draft→published→archived` model this document originally proposed. This section's original reasoning is kept below for record, since the lighter model remains a legitimate alternative this document argued for; the heavier model is what was ultimately approved and is now the vocabulary implemented in `Solution::STATUS_*`.

Original reasoning for the (not-chosen) lighter model, kept for record:
- Problem's heavier, admin-gated pre-publication lifecycle exists because Problem *is* the platform's core, trust-critical demand-signal data — every downstream feature (validation counts, discovery, builder commitments) depends on Problems being vetted before they're treated as real. A Solution carries no equivalent platform-wide trust dependency in this phase (nothing yet validates or aggregates Solutions).
- The closer existing precedent is `problem_evidence`: created directly as `visible`, with admin able to retroactively hide it — a **post-hoc**, not pre-publication, moderation model.

**Why the heavier model was approved instead**: the real abuse risks named in §24/§20 (malicious external links, fake claims, impersonation) were judged to outweigh the smaller-lifecycle argument — the same judgment call this document flagged as an open question rather than resolving unilaterally.

**Phase 5.1 scope**: only the status **vocabulary** was implemented (`Solution::STATUS_DRAFT`/`STATUS_PENDING_REVIEW`/`STATUS_PUBLISHED`/`STATUS_REJECTED`/`STATUS_ARCHIVED`, `Solution::STATUSES`, `Solution::scopePublished()`) and the `status` column (default `draft`).

**Phase 5.2 — IMPLEMENTED**: full transition logic, in `SolutionService`:
- `submitForReview()`: `draft|rejected → pending_review`, owner-only, no data-completeness check beyond the status guard itself (every required content field is already NOT NULL at creation time — see §11 — so there is nothing left that could be missing by submission time, unlike Problem's raw-submission-first flow).
- `publish()`: `pending_review → published` only, sets `published_at = now()`. Admin/super_admin only (`admin` middleware).
- `reject()`: `pending_review → rejected` only, `published_at` stays null. Admin/super_admin only. No rejection-reason field exists — this phase's task explicitly forbade adding one, unlike Problem's `rejection_reason` column.
- `archive()`: `published → archived` only. Admin/super_admin only.

Each is a single-purpose method that IS its own whitelist (no separate `ALLOWED_TRANSITIONS` map, no generic `transitionStatus(string $target)` entry point, and no `PATCH .../status` route) — a deliberate divergence from `ProblemService::transitionStatus()`/`PUT /admin/problems/{id}/status`, per this phase's explicit "do not expose a generic status mutation" instruction. `pending_review → draft` was not implemented — the task named this as something to not invent, and no requirement surfaced a need for it.

## 11. Data Model — field by field

| Field | Classification | Rationale |
|---|---|---|
**Implementation note (Phase 5.1)**: `id`, `problem_id`, `user_id`, `title`, `title_bn`, `slug`, `description`, `description_bn`, `website_url`, `demo_url`, `status`, `published_at`, `deleted_at`, `created_at`, `updated_at` are now real, migrated columns on `solutions`. One divergence from this section's original proposal: `title_bn`/`description_bn` were built **NOT NULL** (required at the database level, not merely "required column, optional value") per the Phase 5.1 task's explicit instruction — a later, more specific decision than this document's own original "optional value" reasoning, which is superseded below.

| `id` | REQUIRED NOW — **implemented** | |
| `problem_id` | REQUIRED NOW — **implemented** | the core relationship, §5 |
| `user_id` | REQUIRED NOW — **implemented** | ownership, §7/§8 — not `owner_id`, not `builder_id`, not `problem_builder_id` |
| `title` | REQUIRED NOW — **implemented** | every piece of content needs one; filled directly by the owner (no AI-structuring exists for Solution yet, §12) |
| `title_bn` | REQUIRED NOW — **implemented, NOT NULL** (supersedes this section's original "optional value" proposal) | bilingual product; every other content-bearing entity has one |
| `slug` | REQUIRED NOW — **implemented, DB-unique** | needed for its own public URL, §21; a service-layer collision-suffix generator (mirroring `ProblemService::ensureSlug()`) is not yet built — that belongs to the API phase |
| `description` | REQUIRED NOW — **implemented** | the core content |
| `description_bn` | REQUIRED NOW — **implemented, NOT NULL** (supersedes this section's original "optional value" proposal) | same bilingual reasoning as `title_bn` |
| `raw_submission` | **DEFERRED** | Problem's `raw_submission` exists *because* AI-structuring was designed in from day one; no Solution-AI phase is planned yet (§12), so there is nothing to structure *from* a raw blob today — adding this column now would be exactly the "column nothing populates yet" this project has repeatedly declined to do. Add it together with a real Solution-AI phase, not before. |
| `website_url` | OPTIONAL NOW — **implemented, nullable** | real, common, cheap; a Solution may not have a live site yet |
| `demo_url` | OPTIONAL NOW — **implemented, nullable** | same reasoning; helps a non-technical reader see the thing works |
| `repository_url` | **DEFERRED** | narrower audience fit — this platform's core users are evaluating a business solution, not auditing source code; genuinely optional value doesn't outweigh adding a field most solutions (including explicitly non-technical ones, per the task's own "managed service" example) would never use. Trivial, non-breaking to add later. |
| contact information | **DEFERRED** | real privacy/spam surface (§24); no established pattern anywhere in this app for exposing a submitter's contact info; a real "message the builder" feature needs its own design, not a bare column |
| category / industry / location (own copy) | **DEFERRED** | already available by querying through `problem_id` (`solution.problem.category`); duplicating them onto Solution now would be denormalized data with no current consumer — exactly the premature-denormalization pattern this project avoids elsewhere |
| `status` | REQUIRED NOW | the lifecycle, §10 |
| `published_at` | REQUIRED NOW | needed for a default "newest first" ordering wherever Solutions are listed, and to timestamp the draft→published transition |
| `admin_notes` | **DEFERRED** | no dedicated admin moderation UI is being designed here (§16 proposes only edit/archive, reusing existing patterns) — add together with whatever future moderation UI actually needs it |
| `deleted_at` (soft delete) | REQUIRED NOW | owner-initiated removal of their own, never-published draft only — same reasoning as `problems.deleted_at`, not redundant with `archived` for the same reason Problem's own design already established (§14 of `PROBLEM_DOMAIN_DESIGN.md`) |
| `created_at` / `updated_at` | REQUIRED NOW | standard |

## 12. Raw Submission / AI Boundary

**No AI is implemented by this document.** Because `raw_submission` is deferred (§11), there is nothing for AI to structure in v1. If a future phase adds AI to Solution, the boundary must be identical to Problem's already-proven hard rule: AI may **suggest** (a cleaner description, a category tag, an "is this response actually on-topic for the stated problem" advisory signal) but must **never** become the authority for Solution approval, validity, whether a problem is solved, or market success — every suggestion stays in an `ai_jobs`-style record until a human explicitly accepts it, exactly the existing Problem pattern, not a new one. **DEFERRED** in full; named here only so a future phase doesn't have to re-derive this boundary from scratch.

## 13. Validation / Feedback Boundary

**`problem_validations` must not be reused for Solution feedback — the semantics are not identical.** `have_problem`/`need_solution`/`willing_to_pay` are demand-side questions about the *Problem* ("is this real, do I want it fixed, would I pay for a fix"); "I'd use this solution" or "this actually works" are supply-side quality/fit judgments about a specific *Solution* — a different question entirely, exactly the distinction the task itself asks to preserve. Every candidate the task names (want-this / would-use / tried-this / feedback / upvote / rating / early-user / willing-to-pay-for-this-specific-solution / actual-customer / solved-my-problem) was classified **LATER**, none **NOW** — mirroring exactly how Phase 4C (community validation) was its own dedicated follow-up phase built only after Problem Core (4B) existed and had real content.

**Phase 5.4 update**: "later" has now arrived as a full architecture review — see `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` for the complete Solution Feedback & Adoption design (structured signals `interested`/`would_use`/`used`/`would_pay` via a new `solution_signals` table, qualitative feedback via a new `solution_feedback` table, both independent of `problem_validations`, no ranking/scoring, no revenue tracking).

**Phase 5.5 update**: the foundation from that review is now implemented — `solution_signals`/`solution_feedback` migrations, `SolutionSignal`/`SolutionFeedback` models, `Solution::signals()`/`Solution::feedback()` relations, factories, and 36 tests.

**Phase 5.6 update**: the backend signal/feedback API is now implemented — `SolutionSignalService`/`SolutionFeedbackService`, their controllers/requests, and `GET /solutions/{slug}` gaining `signal_summary`/`feedback`/`my_signals`/`my_feedback`. **No frontend code exists yet** — that remains for a later phase, per `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §25.

## 14. "Solved" Semantics

**Explicitly deferred — no `solved` field, boolean, or flag anywhere in this document's proposed schema, on either `problems` or `solutions`.** Every candidate meaning the task lists (a builder's claim, a published Solution, owner confirmation, community confirmation, real users, revenue) depends on infrastructure this document either defers or that doesn't exist yet: owner-confirmation and community-confirmation both need Solution feedback (§13, deferred); real-users/revenue need traction infrastructure (§20, deferred); "a Solution is published" is the weakest and most gameable reading (nothing verifies it addresses the problem at all). Inventing a `solved` flag now, resting on none of its real prerequisites, would be exactly the kind of ungrounded field `PROBLEM_OPPORTUNITY_DESIGN.md` already declined to build for `opportunity_score`, for the identical reason. **OPEN QUESTION for a future phase**: once Solution feedback exists, "solved" most plausibly resolves to something like (C) or (D) — an explicit confirmation, not an inference — but that is a real product decision for whenever that evidence exists, not now.

## 15. Public Visibility — IMPLEMENTED (Phase 5.2 API + Phase 5.3 frontend)

`GET /api/v1/solutions/{slug}` returns exactly the published-only shape this section proposed: title, description, owner `{id, name}` (attributed), which Problem it addresses (`{id, slug, title}`, linked back), `website_url`/`demo_url` if present, and `published_at`. No `status` field on the public shape. `pages/solutions/[slug].vue` renders this: localized title/description (`title_bn`/`description_bn` in `bn` locale, falling back to `title`/`description` — a real gain over Problem's own detail page, which does no such switching at all, see the Phase 5.3 update note above), attribution + published date, website/demo buttons only when the URL is present, and a "Related Problem" link back to `/problems/{problem.slug}` (English title only — the nested `problem` object has no `title_bn`, not changed per this phase's "don't modify the backend to make the frontend easier" instruction). No ratings, votes, "solved" badge, or quality score anywhere on the page, per this phase's explicit product-semantics guardrail (§3 of the Phase 5.3 task).

The Problem detail page's "Solutions" section is also now built (`SolutionsSection.vue`, wired into `pages/problems/[slug].vue`) — **this required the smallest architecture-consistent backend addition**: `SolutionService::listPublicForProblem()`/`publishedCountForProblem()`, attached in `ProblemController::show()` and exposed as `problem.solutions`/`problem.solution_count` on `ProblemResource`, mirroring the exact `builder_count`/`builders` precedent (a plain array, not a full `SolutionResource`, attached only on the single-item detail response, never on the paginated list). This is the one point where Phase 5.2's "Solution API stands independently, Problem detail response is not touched" constraint was necessarily revisited, per Phase 5.3's own explicit §11/§32 instruction to make the smallest additive backend change needed — no existing Problem field was removed or retyped, only two new `when(isset(...))`-gated fields added. Capped at the latest 5 published Solutions (`SolutionService::PROBLEM_DETAIL_LIMIT`), with `solution_count` (the true total) shown alongside so the frontend can say "showing 5 of N" — no pagination UI, no browse page. **No full `/solutions` browse/discovery listing page in this phase** (§22) — still not built, unchanged from the original proposal.

The Problem-detail section also includes the authenticated "I have a solution" creation entry point (draft → owner redirected to `/account/solutions/{id}` to continue editing/submitting), and `/account/solutions/{index,[id]}` for the owner's own list/edit/submit-for-review/delete flow — the minimum equivalent of `/account/problems`'s own pattern, per this phase's explicit "implement the minimum equivalent Solution creation UX" instruction (§15 of the Phase 5.3 task).

## 16. Admin Visibility / Moderation — IMPLEMENTED (Phase 5.2), with two corrections to this section's original proposal

Admin sees every Solution regardless of status via `GET /api/v1/admin/solutions`/`GET /api/v1/admin/solutions/{id}` (`SolutionService::listAdmin()`/`findAdminById()`, both `withTrashed()` — mirrors `ProblemService`'s own no-status-filter-unless-requested, admin-sees-trashed-too pattern). Admin gates `pending_review → published|rejected` via three separate endpoints — `POST .../publish`, `.../reject`, `.../archive` — **not** a generic `PATCH .../status` (this phase's explicit instruction, a deliberate divergence from `Admin\ProblemController::updateStatus()`).

**Two corrections, made by this phase's own more specific instructions, superseding this document's earlier proposal**:
1. **Admin does NOT get a content-edit action on Solution** — this section originally proposed admin could edit structured fields at any status (mirroring `ProblemService::updateAdmin()`). The Phase 5.2 task's own admin-capability list (§10 of that task) named only view/publish/reject/archive, never edit — no `Admin\SolutionController::update()` exists. Corrected here rather than left contradicting the actual implementation.
2. **Archive is admin-only, not "owner or admin"** — this section originally proposed the owner could also archive their own Solution, as a deliberate point of difference from Problem. The Phase 5.2 task's own §13 explicitly scoped archive to "Admin/super_admin only," with no owner-archive endpoint requested. Corrected here; no owner-facing archive route exists (`MySolutionController` has no `archive()` method).

Admin does **not** get a hard-delete action on a published Solution — the owner's own hard-delete stays restricted to their own, still-`draft` Solution only, exactly mirroring `ProblemService::deleteOwn()`'s identical restriction (`SolutionService::deleteOwn()`, implemented — see §17). No dedicated admin moderation *queue/page* was built — visibility is the plain `GET /admin/solutions` list/detail pair, living alongside every other admin-only endpoint, not inside the Problem detail screen (Builder visibility's approach) nor a `/problem-reports`-style separate queue UI — no admin *UI* was built at all in this backend-only phase; that choice belongs to whichever future phase builds the admin screen.

## 17. Authorization Summary

**IMPLEMENTED (Phase 5.2)** — corrected from this document's earlier proposal in two rows (Edit, Archive), both superseded by the Phase 5.2 task's own more specific, explicit rules:

| Action | Who | Gate |
|---|---|---|
| Create | any authenticated user | Problem must be `published` (same gate as validations/builders/reports); **not** builder-only (§6) |
| Edit | owner, `draft`/`rejected` only | **corrected** — this section originally proposed "any status," reasoning Solution carries none of Problem's data-integrity concern; the Phase 5.2 task explicitly restricted editing to `draft` (can edit) and `rejected` (can edit and resubmit) only — `pending_review`/`published`/`archived` are not owner-editable. `SolutionService::updateOwn()` enforces exactly this. |
| Submit for review (`draft`\|`rejected` → `pending_review`) | owner | `SolutionService::submitForReview()` |
| Publish / Reject (`pending_review` → `published`\|`rejected`) | **admin/super_admin only** | `SolutionService::publish()`/`reject()`, three separate endpoints, no generic status route — §10/§16 |
| Archive (`published` → `archived`) | **admin/super_admin only** | **corrected** — this section originally proposed "owner or admin"; the Phase 5.2 task explicitly scoped archive to admin/super_admin only, with no owner-facing archive endpoint requested. `SolutionService::archive()`; no `MySolutionController::archive()` exists. |
| Delete/retract | owner, `draft` only | soft delete, mirrors `deleteOwn()` exactly — `SolutionService::deleteOwn()` |

No new role, no new permission system — existing `user`/`admin`/`super_admin` and the existing "admin middleware gates `/admin/*`, ownership is checked in the service layer" pattern cover every case above. Cross-user access (viewing/editing/submitting another user's solution) is 404, not 403, matching `MyProblemController`'s exact "don't confirm another user's record exists" convention — verified by test.

## 18. Multi-Builder / Future Collaboration

**Explicitly not built now.** Directly answering the task's own scenario: if User A and User B both commit to Problem X, and User A creates Solution Y, **User B does not automatically become a collaborator** — there is no mechanism that would cause this, since `problem_builders` and Solution ownership are structurally independent (§6). If real collaboration need appears later, a `solution_users` pivot (mirroring how a real multi-collaborator model would look) is the natural, additive future addition — **DEFERRED**, not designed further here, not required by anything in this phase.

## 19. Solution Success / Traction

**DEFERRED in full.** Users, signups, active users, feedback, revenue, paying customers, retention, and solved-confirmations are all future, evidence-gated additions (mirroring exactly how `PROBLEM_OPPORTUNITY_DESIGN.md` deferred all analogous demand-side metrics until Problem+Validation existed and produced real data to reason about). None belong in the initial Solution entity.

## 20. Security / Abuse — minimum for v1

Reused, not reinvented: authentication (create requires it), published-only Problem gate, standard rate limiting on the create endpoint (the same throttling gap already flagged as missing platform-wide in the Step 09.1 AI discovery report — closing it benefits this too, not a new mechanism). **Not built now, with reasoning**:
- **Duplicate/spam solutions**: no uniqueness block (§9) — the lever is rate limiting, not a hard constraint that would also block a legitimate prolific builder.
- **Malicious links**: no URL-safety scanning (a real external-service integration, clearly out of this phase's scope); `website_url`/`demo_url` are validated only for URL *shape* (Laravel's `url` rule), matching how `problem_evidence.url` is already validated — not for safety.
- **Duplicate-content detection**: deferred, exactly mirroring why Problem's own `duplicate_detection` AI capability remains unbuilt (`AI_ARCHITECTURE.md` §6) — the same infrastructure gap, not a new one.
- **A dedicated report mechanism** (`solution_reports`, or extending `problem_reports`): **deferred**. Extending `problem_reports` would require making it polymorphic (`reportable_type`/`reportable_id`) — directly against this project's own already-stated principle of avoiding polymorphism until a second entity genuinely needs the same shape (`PROBLEM_DOMAIN_DESIGN.md` §2.3's exact reasoning for evidence, reapplied here); a parallel `solution_reports` table duplicates the whole pattern for a risk that has zero real volume yet, since no Solutions exist. Admin's blanket archive privilege (§16) is the v1 lever; a dedicated report mechanism is the natural addition once real abuse is observed — the same evidence-gated posture already used for the Phase 4C validation-removal admin action.
- **Impersonation**: no additional check beyond existing auth — a `user_id` is a real, authenticated account; nothing about Solution introduces a new impersonation surface beyond what already exists for any authenticated action.

## 21. URL / Slug Strategy

**IMPLEMENTED (Phase 5.2): flat `GET /api/v1/solutions/{slug}`, globally unique — not nested under `/problems/{id}/solutions/{slug}`.** This is not an arbitrary choice: Problem itself already establishes the precedent. `/problems/{slug}` is flat despite Problem belonging to a Category/Industry/Location — the platform deliberately does not nest Problem's URL under its category (`FRONTEND_ROUTES.md` §1: "one URL per resource... no language-prefixed duplicate routes," in spirit extended here to "no unnecessary parent-nesting either"). Applying the identical, already-established convention to Solution (which belongs to a Problem the same way a Problem belongs to a Category) means its URL is also flat. The *creation* route is still nested (`POST /problems/{id}/solutions` — the Problem id is the natural parent context for an action that doesn't yet have a slug), matching how `POST /problems/{id}/builders` nests the write while `GET /problems/{slug}` stays flat for reads — the same asymmetry, now applied consistently to Solution too. Unlike Problem (slug deferred until title exists), Solution's slug is generated **at creation** (`SolutionService::generateSlug()`) since title is required upfront — same suffix-on-collision strategy as `ProblemService::ensureSlug()`, no new mechanism, and — also unlike Problem — **immutable once set**: a later title edit never regenerates it (verified by test), avoiding link rot on an already-shared URL. The public-facing `/solutions/[slug]` Nuxt *page* itself is not built yet — that's Phase 5.3.

## 22. Discovery / Search — IMPLEMENTED (Solution Global Browse & Search phase)

**Phase 5.3 status (superseded below)**: no Solution search or `/solutions` browse/listing page existed — reasoned in §15 at the time. The Problem detail page's "Solutions" section was the only discovery surface.

**Solution Global Browse & Search phase update**: a full public `GET /api/v1/solutions` browse/search endpoint + `/solutions` Nuxt page are now implemented, reusing this domain's existing conventions rather than inventing new ones:

- **Search**: bilingual, multi-word AND, against the Solution's own `title`/`title_bn`/`description`/`description_bn` — mirroring `ProblemService::applyCommonFilters()`'s identical search exactly, but never against the related Problem's columns (a Solution's own content is what's being searched).
- **Filters**: `category_id`/`industry_id`/`location_id` filter via the related Problem (`whereHas('problem', ...)`) — **a Solution still has no taxonomy of its own**, per this document's own §4/§23 rejection of "Solution's own category/industry/location." Category/location matching is the same hierarchy-inclusive rule `ProblemService::resolveCategoryIds()`/`resolveLocationIds()` already implement (duplicated into `SolutionService`, not shared via a new abstraction — the two services have no other reason to depend on each other); industry matches exactly, same as Problem's own industry filter.
- **Sorting**: `published_at` only, `asc`/`desc` (default `desc`, newest-first) — **no popularity/traction/signal-count ranking was added, and none is planned**; this document's own §19 (deferred traction/success metrics) and §23 (deferred denormalized counters) are unaffected and still fully deferred.
- **Pagination**: same offset `page`/`per_page` convention (`SolutionService::clampPerPage()`, unchanged) as every other list endpoint.
- **Frontend**: `pages/solutions/index.vue` mirrors `pages/problems/index.vue`'s own filter-form/pagination UI exactly (same `useCommonStore()` category/industry/location dropdowns, same URL-query-param state), reusing `SolutionCard.vue` (extended to also show a short description, published date, and website/demo availability badges) and the existing `solutionsStore.fetchSolutions()` action (already present, previously used only for the fixed "latest 6" homepage section via `fetchRecentSolutions()` — the same endpoint now also powers the full browse page with filters attached).

This is intentionally still the "small, explicit reversal" kind of scope `SolutionService::listPublic()`'s own doc-comment already described for the homepage case, just extended to a real discovery surface: no AI/semantic search, no external search service, no builder/status filter (status is always `published` here), no "validated" sort. If `category`/`industry`/`location` filtering or search needs ever diverge from Problem's own rules, or a future phase proposes ranking by signals/feedback, that remains its own design review — not decided here.

## 23. Deferred Scope (consolidated)

`raw_submission` + AI structuring for Solutions; `repository_url`; contact information; Solution's own category/industry/location (browse/search filters reuse the related Problem's instead — §22); `admin_notes`; a mandatory pre-publication admin review queue (the heavier lifecycle alternative, §10); "solved" semantics; multi-builder/collaboration (`solution_users`); traction/success metrics (users, revenue, retention); a dedicated report mechanism; popularity/traction/signal-count ranking or sort (§22); denormalized counters of any kind; Redis, caching, background jobs, analytics infrastructure.

## 24. Open Questions (consolidated)

1. ~~**Lifecycle weight** (§10)~~ — **RESOLVED (Phase 5.1 vocabulary, Phase 5.2 transitions)**: the heavier, Problem-mirroring lifecycle (`draft → pending_review → published | rejected`, `published → archived`) was explicitly approved, its vocabulary implemented, and full transition logic + role gating built in `SolutionService`/`Admin\SolutionController` — see §10/§16/§17.
2. Should a Solution's own page eventually surface "this builder also committed to this Problem" (a read-time query, not a schema dependency, per §6)? Not designed now — a UI nicety, not a decision blocking implementation.
3. Exactly when (what evidence threshold) the heavier report mechanism or a full discovery page becomes worth building — deliberately left open rather than inventing arbitrary numeric triggers, matching the same posture `PROBLEM_OPPORTUNITY_DESIGN.md` already took for its own analogous open questions.

## 25. Implementation Roadmap

- **5.1 — Solution foundation — IMPLEMENTED**: `solutions` table (§11), `Solution` model, `Problem::solutions(): HasMany` (mirroring `builders()`/`validations()`/`evidence()`/`reports()` exactly), lifecycle status vocabulary as model constants. Smallest possible slice, independently verified (21 tests + full suite + real MySQL migration/tinker check) before any endpoint exists — the same discipline 4F.1 followed for `problem_builders`.
- **5.2 — Solution CRUD & Workflow API — IMPLEMENTED**: `SolutionService` (create/edit/submit/publish/reject/archive/delete + retrieval), `StoreSolutionRequest`/`UpdateSolutionRequest`, `SolutionController`/`MySolutionController`/`Admin\SolutionController`, `SolutionResource`/`OwnSolutionResource`/`AdminSolutionResource`, routes (`POST /problems/{id}/solutions`, public `GET /solutions/{slug}`, `GET|PUT|DELETE /my/solutions[/{id}]` + `POST /my/solutions/{id}/submit`, `GET /admin/solutions[/{id}]` + `POST /admin/solutions/{id}/publish|reject|archive`). 62 API tests + the 21 Phase 5.1 tests + full suite (292/292) + real MySQL, real-Sanctum-cookie-flow verification of the full draft→submit→publish→archive lifecycle. Two of this document's earlier proposals were corrected by the task's own more specific instructions during this phase (no admin content-edit action; archive is admin-only, not owner-or-admin) — see §16/§17.
- **5.3 — Public Solution UX — IMPLEMENTED**: `/solutions/[slug]` Nuxt page, the "Solutions" section + "I have a solution" creation form on the Problem detail page, `/account/solutions/{index,[id]}`, and a **new** `modules/solutions/` store/component module — corrected from this document's original "extend the existing Problem store" proposal: `PROJECT_ARCHITECTURE.md` §7.1's own module-ownership convention ("a new business module gets its own store") was judged the better, more consistent fit once actually building it, since Solution's create/edit/submit/delete state has nothing in common with Problem's own state shape. The one place Problem's own store/resource *was* touched: `ProblemController::show()`/`ProblemResource` gained `solution_count`/`solutions` (additive, §15) so the Problem detail page's Solutions section needs no separate request. No frontend test framework exists in this project (`package.json` has no test script/dependency) — none was added, per this phase's explicit "do not introduce a new testing framework" instruction; verification was build + SSR/manual + the new backend integration tests instead.
- **5.4 — Admin Solution visibility**: an admin-facing UI over the now-implemented admin API — visibility plus publish/reject/archive actions, on the existing admin Problem detail screen or a new `/solutions` screen (undecided, §16). Not started.
- **Deferred, not scheduled**: everything in §23, each its own future, evidence-gated phase.

## 26. Decision Summary

| Decision | Status |
|---|---|
| No existing Solution concept found in the codebase | **APPROVED** (a factual finding, not a design choice) |
| Solution = authored proposal/description, not a verified launched product | **PROPOSED** |
| One Problem → Many Solutions | **IMPLEMENTED** (Phase 5.1 — `solutions.problem_id` FK, `Problem::solutions()`) |
| `problem_builders` is an optional, structurally independent signal, not a Solution prerequisite/FK/ownership source | **IMPLEMENTED** (Phase 5.1 — no `builder_id`/`problem_builder_id` column exists; verified by test) |
| Solution ownership via `user_id` (direct User FK), not `owner_id`/`builder_id`/`problem_builder_id` | **IMPLEMENTED** (Phase 5.1) |
| No unique `(problem_id, user_id)` constraint | **IMPLEMENTED** (Phase 5.1 — confirmed absent from the migration) |
| Lifecycle: `draft → pending_review → published \| rejected`, `published → archived` | **IMPLEMENTED** (Phase 5.1 vocabulary + Phase 5.2 transition logic — `SolutionService::submitForReview()/publish()/reject()/archive()`, §10) |
| `raw_submission` deferred; title/description directly authored in v1 | **IMPLEMENTED** (Phase 5.1 — no `raw_submission` column; `title`/`description` are required, non-nullable) |
| `website_url`/`demo_url` optional now; `repository_url`/contact info deferred | **IMPLEMENTED** (Phase 5.1 — nullable columns) / **DEFERRED** |
| Solution's own category/industry/location deferred (read through `problem_id`) | **IMPLEMENTED** (Phase 5.1 — no such columns exist) |
| No AI in this phase; future AI bounded by the same admin-accept rule as Problem | **DEFERRED** |
| No reuse of `problem_validations` for Solution feedback; all feedback concepts deferred | **PROPOSED** / **DEFERRED** |
| No `solved` field anywhere in this phase | **DEFERRED — OPEN QUESTION for a later phase** |
| Flat `GET /api/v1/solutions/{slug}` + `/solutions/[slug]` Nuxt page, no nested URL, no browse/search page | **IMPLEMENTED** (Phase 5.2 API route + Phase 5.3 page) |
| Solution's own bilingual content switching on public pages (`title_bn`/`description_bn` in `bn` locale) | **IMPLEMENTED** (Phase 5.3 — a discovered gain over Problem's own detail page, which does no such switching; see the Phase 5.3 update note above) |
| Problem detail gains a "Solutions" section (latest 5 published, linked list) + authenticated "I have a solution" creation form | **IMPLEMENTED** (Phase 5.3 — required one small additive backend change, `solution_count`/`solutions` on `ProblemResource`, §15) |
| `/account/solutions/{index,[id]}` — owner's own list/edit/submit/delete UX | **IMPLEMENTED** (Phase 5.3 — minimum equivalent of `/account/problems`, per that phase's explicit instruction) |
| A new `modules/solutions/` Pinia store/component module (not an extension of the Problem store) | **IMPLEMENTED** (Phase 5.3 — corrected from this document's original "extend the Problem store" roadmap proposal; see §25) |
| No Solution feedback/rating/vote/"solved" badge/quality score anywhere in the frontend | **APPROVED** (unchanged product-semantics guardrail, verified absent) |
| No frontend testing framework introduced | **APPROVED** (none existed before Phase 5.3; none added — no test script/dependency in `package.json`) |
| Admin: gates `pending_review→published\|rejected` via three separate endpoints, no generic status route, no content-edit action, no hard-delete-of-published | **IMPLEMENTED** (Phase 5.2 — corrected from this document's original "admin can also edit" proposal, §16) |
| Owner: can edit only `draft`/`rejected` (not "any status" as originally proposed), cannot archive (admin-only, not "owner or admin" as originally proposed), can hard-delete only while draft | **IMPLEMENTED** (Phase 5.2 — two corrections from this document's original proposal, §16/§17) |
| No collaboration/`solution_users` pivot | **DEFERRED** — verified absent from the Phase 5.1 schema |
| No dedicated report mechanism / no polymorphic reports table | **DEFERRED** |
| No denormalized counters, no Redis, no caching, no new packages | **IMPLEMENTED/APPROVED** (verified absent from the Phase 5.1 migration; unchanged project-wide principle) |

**Phase 5.1 status**: `solutions` migration, `Solution` model, `SolutionFactory`, `Problem::solutions()` relation, and 21 foundation tests — implemented and verified (full backend suite + real MySQL).

**Phase 5.2 status**: `SolutionService`, `StoreSolutionRequest`/`UpdateSolutionRequest`, `SolutionController`/`MySolutionController`/`Admin\SolutionController`, `SolutionResource`/`OwnSolutionResource`/`AdminSolutionResource`, all routes, and 62 API tests — implemented and verified (292/292 full suite + Pint + real MySQL through the actual Sanctum cookie/CSRF flow, full draft→submit→publish→archive lifecycle).

**Phase 5.3 status**: `pages/solutions/[slug].vue`, `pages/account/solutions/{index,[id]}.vue`, `modules/solutions/{stores/solutions.js, components/{SolutionCard,SolutionsSection}.vue}`, the Problem detail page's new "Solutions" section, `en.json`/`bn.json` `solutions` namespace, and the small additive backend change (`SolutionService::listPublicForProblem()`/`publishedCountForProblem()`, `ProblemController::show()`, `ProblemResource`) plus 10 new backend integration tests — implemented and verified (302/302 full backend suite + Pint + `nuxt build` + real-MySQL/real-SSR manual verification of published/draft/pending/rejected/archived/soft-deleted visibility and the Problem detail integration). No admin UI, Vue-admin component, AI, Solution feedback/validation/rating, search/browse page, analytics, traction, revenue, collaboration, or messaging exists anywhere in this project.
