# Jogaar Bangladesh — Problem Domain Design

**Status: implemented (Phase 4B — Problem Core).** This document was the design implemented against. It remains the source of truth for the *decisions*; where the actual implementation differs from what's written below, that difference is called out inline as **"Phase 4B:"** with the reason — the code is authoritative for exact column/endpoint shape, this document is authoritative for the reasoning. It supersedes the speculative Phase-0 sketch in `DATABASE_DESIGN.md` §3–§4 (Problems / Community Validation) and `AI_ARCHITECTURE.md`, both of which this document builds on rather than replaces (AI_ARCHITECTURE.md's provider abstraction and `ai_jobs`/`ai_logs` design are validated here, not redesigned).

## Phase 4B implementation notes (read this first)

> **Update (Phase 4C):** `problem_validations` — out of scope for Phase 4B as this section originally explained — is now implemented. See `docs/PROBLEM_VALIDATION_DESIGN.md` for its design and the Phase 4C final report for what was built. Everything below describes Phase 4B's own scope and remains accurate as a record of that phase.

`problem_validations` (and therefore "I have this problem"/"I would pay"/tags/builder interest) were **out of scope** for Phase 4B by explicit instruction — only `problems`, `problem_evidence`, `problem_reports`, plus the first real `ai_providers`/`ai_jobs`/`ai_logs` implementation, were built. Within that scope, the actual implementation differs from this document in a few deliberate, narrow ways:

1. **`solution_demand_count`/`willing_to_pay_count` omitted from `problems`.** Their only writer, `problem_validations`, doesn't exist yet — adding two denormalized counters nothing populates would repeat the exact mistake this document itself warns against for `opportunity_score` (§12). Add both together with the Validation phase.
2. **`is_featured`/`duplicate_of_id` — IMPLEMENTED (Phase 5.18).** Originally omitted from Phase 4B for the same "don't add a column nothing writes to" reasoning as above; both now have a real, bounded consumer. `is_featured`: `PUT /admin/problems/{id}/featured` (admin-only toggle, only while `status=published`), exposed on both public and admin `ProblemResource`, filterable via `GET /problems?is_featured=1`, and surfaced in a homepage "Featured Problems" section (`pages/index.vue`, `?is_featured=1&per_page=3`, no section rendered when none are featured). `duplicate_of_id`: `POST /admin/problems/{id}/merge` implements exactly §10's "Merge into duplicate" outcome — only from `pending_review`, rejects self-merge and merging into an already-duplicate problem (no duplicate chains), sets `status=archived` + `reviewed_by`/`reviewed_at` on success; admin-only visibility (`AdminProblemResource`), never on the public resource. **Still deferred**: a redirect from a merged problem's old slug to its canonical, a search/autocomplete picker for the canonical problem, an AI/similarity "possible duplicates" suggestion, and a homepage "Trending" section (needs velocity data — `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §6 already defers this).
3. **`problem_evidence.status` added** (`visible`/`hidden`, default `visible`) — not in this document's original column list. Phase 4B's approved admin API includes `PUT .../evidence/{id}/status`, which needs something to toggle. Same deactivate-instead-of-delete convention as every other module.
4. **Report `reason` values** follow this document's set (`spam`/`duplicate`/`offensive`/`misleading`/`other`) — the Phase 4B task prompt's own example list used slightly different wording ("inappropriate", "sensitive information"); this document was treated as the authority per its own instruction to do so.
5. **Owner→pending_review is an explicit action (`submitForReview()`), not automatic on AI completion.** §7 below originally read straight from `AI_ARCHITECTURE.md` §4/§9 ("problem status moves draft → pending_review once structuring completes"). Phase 4B's task prompt described a flow where the owner reviews AI suggestions *before* submitting — and separately required exactly the service-method set `submitForReview()/publish()/reject()/archive()`, which only makes sense if the first transition is owner-triggered. Implemented that way; §7's diagram below is updated to match.
6. **A third Resource, not two.** §13 argued Problem needs a public/admin two-Resource split. In practice the *owner's own view* ("my/problems") is a genuine third sensitivity tier — they may see their own `raw_submission` and `status`/`rejection_reason` (it's their own text, no new exposure) but never `admin_notes` or reviewer identity. Implemented as `OwnProblemResource`, distinct from both `ProblemResource` (public) and `AdminProblemResource`.
7. **Search is `LIKE`-based, not `MATCH...AGAINST`.** The `FULLTEXT` index on `(title, description)` from §11 is still created (MySQL only, guarded off on the sqlite test database) exactly as designed, but the query layer uses simple `LIKE '%term%'` filtering rather than full-text match syntax — simpler, portable across MySQL and the sqlite test database, and "simple database filtering" is exactly what Phase 4B's task asked for. Swapping in `MATCH...AGAINST` (or a real search engine, per the already-approved `SearchService` abstraction) later doesn't touch the index, only `ProblemService`'s query.
8. **`AiProviderInterface` ships with one method, not eleven.** §9's table validates the *storage* design (`ai_jobs`/`ai_logs`, confidence-in-JSON, provider neutrality) — all of that is implemented as designed. But `AI_ARCHITECTURE.md` §2's interface sketch lists eleven methods (`suggestCategory`, `detectDuplicates`, `analyzeOpportunity`, ...); Phase 4B only builds and calls `structureProblem()`. Shipping ten unused interface methods (each necessarily a stub that throws) would be exactly the "half-finished implementation" this project's own principles rule out. The interface grows one method at a time, with the phase that actually needs it — the same convention already used for `ai_jobs.request_type` being a plain string rather than a fixed list.
9. **No real AI provider is connected.** No OpenAI/Gemini/Claude package or API key was approved in this phase. `StubAiProvider` is a deterministic, zero-dependency heuristic (reshapes `raw_submission` into a `title`/`description` suggestion; never guesses category/industry/location) that lets the full `ai_jobs`/`ai_logs` pipeline and the admin accept-suggestion flow run and be tested end-to-end honestly, without pretending to call a real model. See the Phase 4B final report §H/§M for the open decision this leaves.

This document was written after re-reading the actual implemented Category/Industry/Location/User modules (models, services, Form Requests, resources, migrations, tests) and the Nuxt/admin frontend conventions established through the Core Reference Data step — every recommendation below follows those exact patterns (plain-string status/type columns, one Service per entity, Controller→Request→Service→Model→Resource, single vs. Admin-specific Resource decided by actual data sensitivity, no DB enums, no polymorphism without a current need).

## 1. Domain Overview

A Problem moves through three distinct data states over its life, and the schema should reflect that rather than blur it:

1. **What the user said** — the raw, unedited submission. Immutable. Never overwritten by AI or an admin.
2. **What the record currently says** — the structured, authoritative fields (title, description, category, industry, location, frequency, severity, workaround). This is what's displayed once published, and what an admin edits during review.
3. **What AI suggested, at various points** — proposals, not facts. Never written directly into (2); always mediated through an explicit admin accept, per `AI_ARCHITECTURE.md`'s existing hard rule.

The recommendation in this document keeps (1) and (2) as columns on **one** `problems` table (not a separate submissions entity — see §2 for why), and keeps (3) entirely in the already-designed `ai_jobs`/`ai_logs` tables, untouched.

## 2. Core Entities

### 2.1 `problems` — CORE NOW

The single authoritative record. Columns, grouped by the three states above:

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `user_id` | bigint FK→users.id | submitter |
| `raw_submission` | text | **write-once** — set at creation, never modified by AI, admin edits, or the owner. See §3. |
| `title` / `title_bn` | varchar, nullable until structured | empty on a fresh `draft` before AI/admin fills it in |
| `slug` | varchar unique | generated from the English `title` once one exists, same convention as `categories`/`industries`/`locations` — see DATABASE_DESIGN.md §3 note |
| `description` / `description_bn` | text, nullable until structured | |
| `category_id` | bigint nullable FK→categories.id | single, nullable — see §6 |
| `industry_id` | bigint nullable FK→industries.id | single, nullable — see §6 |
| `location_id` | bigint nullable FK→locations.id | single, nullable, any hierarchy level — see §6 |
| `frequency` | varchar nullable, one of `rarely`\|`sometimes`\|`often`\|`daily` | plain string, not a DB enum — established convention |
| `severity` | varchar nullable, one of `low`\|`medium`\|`high`\|`critical` | plain string |
| `current_workaround` / `current_workaround_bn` | text nullable | |
| `affected_people_count` | int nullable | admin/AI estimate, not a computed count |
| `solution_demand_count` | int default 0 | denormalized from `problem_validations` — justified below, §12 |
| `willing_to_pay_count` | int default 0 | denormalized, same reasoning |
| `status` | varchar, one of `draft`\|`pending_review`\|`published`\|`rejected`\|`archived` | plain string; the lifecycle — see §5 |
| `is_featured` | boolean default false | homepage curation |
| `duplicate_of_id` | bigint nullable FK→problems.id, `nullOnDelete` | set when an admin merges a confirmed duplicate — see §10 |
| `rejection_reason` | text nullable | shown to the submitter |
| `admin_notes` | text nullable | internal only, never in any public or owner-facing response |
| `reviewed_by` | bigint nullable FK→users.id | admin who last actioned it |
| `reviewed_at` | timestamp nullable | |
| `published_at` | timestamp nullable, index | |
| `deleted_at` | timestamp nullable | soft delete — owner-initiated removal of an unpublished draft; see §14 for why this is *not* redundant with `status=archived` |
| `created_at` / `updated_at` | timestamp | |

Indexes: `slug` (unique), `status`, `category_id`, `industry_id`, `location_id`, `published_at`, `created_at`, composite (`status`, `published_at`) for the public listing query, and a MySQL `FULLTEXT` index on (`title`, `description`) added **at creation time** — cheap now, an `ALTER TABLE ... ADD FULLTEXT` on a populated table later is not; see §11.

Deliberately **not** included, versus the original Phase-0 sketch — see §9 for `opportunity_score` and §12 for `view_count`/`visibility`.

### 2.2 `problem_validations` — CORE NOW

One row per (problem, user, signal type) — validated as sound in §4, kept from the original sketch with the plain-string-type fix applied.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `problem_id` | bigint FK→problems.id | index |
| `user_id` | bigint FK→users.id | index |
| `type` | varchar, one of `have_problem`\|`need_solution`\|`willing_to_pay` | plain string |
| `expected_budget` | varchar nullable, one of the existing budget tiers | only meaningful when `type=willing_to_pay`; kept as one nullable column rather than a third table, since it's a single extra field, not a new concern |
| `created_at` | timestamp | |

Unique composite (`problem_id`, `user_id`, `type`) — a user can independently give multiple *different* signals on the same problem (that's the point), but not duplicate the same one.

### 2.3 `problem_evidence` — CORE NOW

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `problem_id` | bigint FK→problems.id | index |
| `user_id` | bigint FK→users.id | submitter or owner |
| `type` | varchar, one of `image`\|`link`\|`document` | plain string |
| `file_path` | varchar nullable | for image/document |
| `url` | varchar nullable | for link |
| `description` | text nullable | |
| `created_at` | timestamp | |

Unchanged from the original sketch other than the enum→string fix. Not polymorphic — evidence is specifically about problems, there's no current second entity that needs "evidence," so a plain `problem_id` FK is correct per principle #10.

### 2.4 `problem_reports` — CORE NOW

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `problem_id` | bigint FK→problems.id | index |
| `user_id` | bigint FK→users.id | reporter |
| `reason` | varchar, one of `spam`\|`duplicate`\|`offensive`\|`misleading`\|`other` | plain string |
| `note` | text nullable | |
| `status` | varchar, one of `open`\|`reviewed`\|`dismissed`, default `open` | index |
| `resolved_by` | bigint nullable FK→users.id | |
| `resolved_at` | timestamp nullable | |
| `created_at` | timestamp | |

An open report does **not** change `problems.status` — reporting and the problem's own lifecycle are independent (§5, §14). No soft delete — this is an internal moderation queue, not user-facing content.

### 2.5 `ai_jobs` / `ai_logs` — already designed, unchanged

Fully specified in `AI_ARCHITECTURE.md` and `DATABASE_DESIGN.md` §7. Problems is their first real consumer, not a reason to redesign them. Validated in detail in §9.

## 3. Raw Submission vs. Structured Problem

The task explicitly raised three options. Recommendation: **B, refined** — raw submission and structured fields on one `problems` table, with `raw_submission` treated as write-once.

- **A (structured only, discard raw input)** — rejected outright. Violates "preserve raw user input" and `AI_ARCHITECTURE.md`'s own hard rule. Also destroys the trust signal of "here's exactly what the person said," which matters for a platform whose entire premise is *evidence*.
- **C (separate `problem_submissions` + `problems` entities)** — genuinely appealing for one reason: it would let *multiple* raw submissions from different users map to *one* canonical problem, which is conceptually the cleanest model for duplicate handling ("12 people described this in their own words"). But it's a second top-level entity, more joins, more surface area — and it solves a problem Phase 1 doesn't have yet. At current expected volume, most problems come from one submission each; formally tracking "N raw submissions collapsed into one problem" is a real but *future* refinement. Revisit if/when duplicate volume becomes common enough that showing "12 people described this" becomes a real credibility feature.
- **B (one table, both fields)** — recommended. `raw_submission` is captured once at `POST /problems` and never touched again, by anyone, including the owner's own edits (which only ever touch the structured fields) and including AI (which writes to `ai_jobs.output_payload`, never to `problems.raw_submission`). If a submission turns out to duplicate an existing published problem, the *new* problem row (with its own intact `raw_submission`) gets `duplicate_of_id` set and archived — nothing is lost, nothing needs a second table.

## 4. User Relationships — What's a Column, a Table, or Deferred

| Interaction | Treatment | Reasoning |
|---|---|---|
| Submitted the problem | `problems.user_id` column | trivial, one fact, no table needed |
| "I have this problem" / "I need a solution" / "I would pay" | `problem_validations` row, `type` column | see below — one row-per-signal-type beats three booleans or three tables |
| Willingness-to-pay amount | `problem_validations.expected_budget` (nullable) | one extra column on the same row, not a new table |
| Comment | **deferred** | not in the product's core loop (submit→validate→evidence→builder); see §16 |
| Evidence submission | `problem_evidence` table | see §2.3 |
| Report/abuse | `problem_reports` table | see §2.4 — needed from day one for trust/safety |
| Builder interest | **deferred entirely**, per explicit instruction | Problem needs no builder-aware column now; a future `builder_interests.problem_id` FK is all that's required, added when that phase starts |

**Why `problem_validations` with a `type` column, not three boolean columns or three separate tables:** a user can independently assert multiple signals at different times (first "I have this problem," days later "I'd pay for a fix") — that's naturally *multiple rows*, not one row with evolving booleans. A `type` column (not a 4th/5th/6th table) also means adding a future signal type is a data change, not a migration. This is the one table in this domain that most resembles a "generic interactions" table — deliberately not generalized further (no polymorphic `interactable_type`) because every interaction here is specifically about problems; there's no second entity needing the same shape today.

## 5. Problem Lifecycle

**One `status` column**, five values, no DB enum: `draft` → `pending_review` → `published` | `rejected`, with `archived` reachable only from `published`. This matches what `AI_ARCHITECTURE.md` §9 already committed to — validated, not redesigned.

**Is moderation status separate from lifecycle status?** No — for this product they're the same thing. `pending_review` *is* "awaiting moderation"; `rejected` *is* "moderation declined it." Where they genuinely diverge is **abuse reports against an already-published problem** — and that's already a separate, additive concern (`problem_reports.status`), not a reason to add a second status field to `problems`. A published, reported problem stays `published` while the report sits in the moderation queue; an admin acting on the report might *then* change the problem's status, but the report itself never forces it.

**Is visibility separate from status?** Recommend **no**, deferred. The original sketch had a `visibility` (`public`/`private`/`unlisted`) column alongside `status`. In practice, for this product, status already determines who can see a problem: `draft`/`pending_review`/`rejected` → owner + admin only; `published` → everyone; `archived` → not in public listings, direct link behavior is a query-layer policy decision, not a new column. Adding `visibility` now would be flexibility without a current use case — exactly what principle #2 warns against. Revisit only if a real need for "permanently private, never submitted for review" problems appears.

## 6. Category / Industry / Location Relationships

**Single nullable FK for each, not many-to-many.** A problem has one primary category, one primary industry, one primary (possibly hierarchical) location — matching the original sketch and how the already-implemented `categories`/`industries`/`locations` modules were built. Cross-cutting, multi-value tagging is what `tags` (already designed, many-to-many via `problem_tag`) is *for* — duplicating that many-to-many pattern on category/industry/location as well would be solving the same "this also relates to X" need twice.

- **`category_id`**: single, nullable. Points at either a root category or a subcategory (the two-level cap already enforced for categories doesn't constrain which level a *problem* attaches to).
- **`industry_id`**: single, nullable. Same reasoning.
- **`location_id`**: single, nullable, and may point at **any level** of the division→district→upazila hierarchy — a problem can be as broad as "Dhaka Division" or as specific as "Savar Upazila," submitter's choice.

**Nationwide vs. unknown location — a real distinction, deliberately collapsed for now.** The product context explicitly separates "nationwide problem" (deliberately not tied to one place) from "unknown location" (not yet specified). Both map to `location_id IS NULL` in this design. That's a genuine simplification, not an oversight — there's no described feature today that needs to filter "show me only *deliberately* nationwide problems" versus "problems missing location data." If that distinction becomes a real product need (e.g. for a data-completeness admin view, or a "nationwide" filter), the fix is a small `is_nationwide` boolean, added later, not a reason to build it now. Flagged explicitly in §J of the final report.

## 7. Problem Lifecycle → Submission → AI → Moderation → Publication Flow

> **Current flow (one-step submission, 2026-10-22):** with the AI pipeline gone (Phase 5.32), the owner's draft→submit step had nothing left to wait for, so `POST /api/v1/problems` now takes `{title, raw_submission, category_id?, industry_id?, location_id?}` and creates the problem directly in `pending_review` — `description` is seeded from `raw_submission`, a slug is generated from `title`, the owner is notified, and both `problem_created` and `problem_submitted_for_review` analytics events are recorded. `draft` stays a valid status only for rows created before this change; `POST /my/problems/{id}/submit` remains for them. The owner can still edit structured fields while `pending_review`. **"Others" suggestions:** the submit form's category and location selects end with an "Others" option that reveals a text box; the text is stored as `suggested_category`/`suggested_location` (never alongside the matching id). During review the admin edits it and approves — creating a real, active Category/Location assigned to the problem, so it becomes a normal option for everyone — or maps it to an existing option, or dismisses it (`ProblemSuggestionService`). The diagram below is the original AI-era design, kept for history.

Confirms and extends `AI_ARCHITECTURE.md` §4, specifically for Problems:

```
POST /api/v1/problems (synchronous)
  → validate raw text, create `problems` row: status=draft, raw_submission set, everything else empty
  → dispatch ProcessProblemWithAi job (async, queued — unchanged from AI_ARCHITECTURE.md)

AI processing (async)
  → ai_jobs row: request_type=structuring → suggests title/description/category/industry/location/frequency/severity/workaround
  → follow-up ai_jobs: category/industry/location/tag suggestion (if tags are ever wired in), duplicate_detection
  → problem status: draft → pending_review once structuring completes
  → AI never writes to `problems` columns directly — output stays in ai_jobs.output_payload (hard rule, unchanged)

Admin review (synchronous, human-driven)
  → admin sees raw_submission + current structured fields + AI suggestions side by side
  → accepts/edits fields individually → writes land in `problems` columns only now
  → Approve & Publish (status → published, published_at set) | Reject (status → rejected, rejection_reason set) | Merge into duplicate (duplicate_of_id set, status → archived)

Community (synchronous, ongoing, only on published problems)
  → validations, evidence accumulate
  → reports may be filed independently, don't block the above
```

Nothing here requires new queue/job infrastructure beyond what `AI_ARCHITECTURE.md` already specifies — this section confirms Problems is that architecture's primary consumer, it doesn't add to it.

## 8. Validation Model

Covered in §2.2 and §4. Restating the core decision: **one `problem_validations` table, one row per (problem, user, signal type)**, not a giant table with every possible field, not three separate tables, not three boolean columns. `solution_demand_count`/`willing_to_pay_count` on `problems` are maintained by a model observer on this table (create/delete) — see §12 for why that denormalization is justified now.

## 9. AI Storage Model

`AI_ARCHITECTURE.md`'s existing design is sound and is **validated, not redesigned**, against every question this task raised:

| Question | Answer | Where |
|---|---|---|
| Should AI overwrite human-entered data? | Never | hard rule, §1 |
| Should AI output be stored separately? | Yes | `ai_jobs.output_payload`, never written into `problems` |
| Should AI processing have a status? | Yes | `ai_jobs.status`: queued/processing/completed/failed |
| Should model/provider/version be recorded? | Yes | `ai_jobs.ai_provider_id` (live FK, used for retries) + `ai_logs.provider`/`model` (snapshot, survives provider deletion) |
| Should confidence be recorded? | **Inside `output_payload` JSON, no dedicated column** | see below |
| Should human/admin corrections be preserved? | Yes, implicitly | `output_payload` is immutable once written; `problems.*` holds the (possibly corrected) accepted value — diffing the two always shows what changed |
| How can AI processing be re-run later? | Dispatch a new `ai_jobs` row against the same `problem_id` | no uniqueness constraint blocks this; `ai_jobs.problem_id` is already nullable-and-repeatable by design |

**On confidence specifically:** a dedicated `confidence` column was considered and rejected. Different `request_type`s produce differently-shaped confidence (a "structuring" job's confidence is naturally per-field, not one score; a "duplicate_detection" job's confidence is per-candidate). Forcing one column would guess at a shape prematurely and violates "avoid generic metadata columns unless clearly justified" in the other direction (forcing structure where JSON's flexibility is the actually-justified choice). Confidence, when a provider returns it, lives inside `output_payload`.

**Provider neutrality**, confirmed: no `openai_response`/`gemini_response`-style columns anywhere. `output_payload`'s JSON shape is normalized *by convention in the provider implementations* (`OpenAiService`/`GeminiService`/`ClaudeService` all return the same shape for the same `request_type`, via the `AiResult` value object) — the database enforces nothing provider-specific, and never will need to.

## 10. Duplicate Problems

Three distinct concepts, three different (and already-mostly-existing) treatments — no new relationship table needed:

1. **Possible duplicate** (AI-suggested, unconfirmed) — already fully covered by `ai_jobs` with `request_type=duplicate_detection`; the candidate list + scores live in that job's `output_payload`. Nothing new to build.
2. **Merged duplicate** (admin-confirmed) — `problems.duplicate_of_id`, self-referencing nullable FK, exactly as originally sketched. The duplicate is archived, the canonical problem remains. CORE NOW.
3. **Related problem** (similar but independently valid, not a duplicate) — recommend **computing this on demand**, not a persisted `problem_relations` table. A simple same-category/same-industry query, optionally enriched by AI's `findRelated()` output when available, is sufficient and avoids a graph-shaped table for a feature with no described editorial-curation need yet. If "admin explicitly links these problems as related" becomes a real requirement, a lightweight pivot table is a small, non-breaking addition later.

## 11. Search and Filtering (MySQL, no external engine)

Consistent with `API_DOCUMENTATION.md` §7's already-approved `SearchService` abstraction (MySQL full-text now, swappable later). For Problems specifically: standard B-tree indexes on `status`, `category_id`, `industry_id`, `location_id`, `published_at`, `created_at`, plus a `FULLTEXT` index on (`title`, `description`) added at table-creation time. That last point is a deliberate, low-cost-now decision: adding `FULLTEXT` to an already-populated, actively-written table later is a heavier operation than including it in the initial migration.

## 12. Analytics — What's Denormalized, What's Not

| Value | Treatment | Reasoning |
|---|---|---|
| `solution_demand_count`, `willing_to_pay_count` | **Denormalized on `problems`** (kept from original sketch) | These appear on every listing row; computing `COUNT(*)` per row on every request doesn't scale past a small dataset. A model observer on `problem_validations` (create/delete) keeps them current — narrow, justified, exactly two columns. |
| `affected_people_count` | Plain nullable column, not a counter | It's an estimate (admin/AI), not derived from any table — not really "denormalization" in the caching sense. |
| `view_count` | **Deferred — do not add** | This would be a write on every page view. `analytics_events` (already designed, general-purpose) already captures `page_view` events with `entity_type=problem`; a dedicated counter column would just duplicate what that table already records. "Trending" is computed from `analytics_events`, not a `problems` column. |
| `opportunity_score` + 6 component scores | **Deferred — do not add yet** | Populating these requires the AI opportunity-analysis pipeline and admin-configurable weights (`settings`), neither of which exists yet. Adding seven nullable decimal columns now that nothing writes to for months is precisely "creating columns because a future feature might exist." Add them via a follow-up migration when the Opportunity Analysis phase is actually built — a trivial, non-breaking change at that point. |
| `is_featured` | Plain boolean, kept | Simple, zero dependencies, directly serves the already-designed homepage "Trending/Featured" sections. |

No analytics *tables* are introduced by the Problems module — `analytics_events`/`analytics_daily_stats` (already designed) are the only analytics infrastructure, and Problems is just another `entity_type` they can reference.

## 13. Public vs. Admin Data Boundaries

Unlike Categories/Industries/Locations (where a single `Resource` class served both audiences, because nothing in them was sensitive), **Problem needs the two-Resource pattern already established for Users** — because here the data genuinely differs in sensitivity, not just in convenience:

**Public (`ProblemResource`):** `title`/`title_bn`, `description`/`description_bn`, `slug`, `category`, `industry`, `location`, `frequency`, `severity`, `current_workaround`, `solution_demand_count`, `willing_to_pay_count`, `is_featured`, `published_at`. Only ever returned when `status=published` (and not soft-deleted).

**Admin (`AdminProblemResource`):** everything above, plus `raw_submission`, `status`, `user_id`/submitter info, `duplicate_of_id`, `rejection_reason`, `admin_notes`, `reviewed_by`/`reviewed_at`, and (via a separate endpoint, not embedded) the latest `ai_jobs` per `request_type` for the review screen.

`raw_submission` and `admin_notes` in particular must **never** appear in any public or owner-facing response — a submitter reviewing their own pending problem sees the structured fields they can edit, not a guarantee of raw-text exposure beyond what they themselves wrote.

## 14. Privacy and Abuse — Minimum Requirements

- **Reporting**: `problem_reports`, independent of the problem's own status (§5, §2.4).
- **Moderation**: the `status` field itself *is* the moderation mechanism — no separate moderation table needed.
- **Hiding sensitive raw submissions**: a Resource-layer rule (§13), not a schema concern — enforce via `AdminProblemResource` vs `ProblemResource`, the same way `UserResource` already never exposes `password`.
- **Soft deletion vs. archive — these are not redundant, despite looking similar:**
  - `deleted_at` (soft delete): **owner-initiated** removal of their **own, never-published** draft. No public history exists to preserve; the row is hidden from everyone including the owner's own "my submissions" list, matching how a user might expect "delete" to behave for something nobody else ever saw.
  - `status=archived`: a **published** problem being retired (often via a duplicate merge). It *was* public; its slug/history may still be worth resolving for transparency or SEO continuity, just not listed. An admin action, not an owner action.
  
  A problem is never both — archived problems were published (had to be, to reach that state from `published`), and soft-deleted drafts never were.
- **Internal moderation notes**: `admin_notes` (§2.1), trivial, zero complexity cost, never exposed publicly.

## 15. Proposed ER-Style Summary

```
users ──< problems (user_id, reviewed_by)
categories ──< problems (category_id, nullable)
industries ──< problems (industry_id, nullable)
locations ──< problems (location_id, nullable, any hierarchy level)
problems ──< problems (duplicate_of_id, self-referencing, nullable)

problems ──< problem_validations >── users
problems ──< problem_evidence >── users
problems ──< problem_reports >── users (reporter), users (resolved_by)

problems ──< ai_jobs (already designed) ──< ai_logs (already designed)
```

### CORE NOW

| Table | Purpose |
|---|---|
| `problems` | the record itself — see §2.1 for full column list |
| `problem_validations` | "I have this / need this / would pay" signals |
| `problem_evidence` | supporting proof |
| `problem_reports` | abuse/moderation queue |
| `ai_jobs`, `ai_logs` | already designed (AI_ARCHITECTURE.md); Problems is their first consumer |

### FUTURE / DEFERRED

| Table / Column | Deferred until |
|---|---|
| `problem_comments` | a Community/Engagement phase — not part of the core validation loop |
| `problem_tag` (pivot) + tag-assignment UI | category/industry/location already give 3 filter dimensions; add tags when search/discovery demand justifies a 4th |
| `problems.opportunity_score` + 6 component score columns | the Opportunity Analysis phase (needs AI pipeline + configurable `settings` weights) |
| `problems.view_count` | never, as a column — reuse `analytics_events` instead |
| `problems.visibility` | if a "permanently private draft" need appears |
| `problems.is_nationwide` | if distinguishing "deliberately nationwide" from "location not yet set" becomes a real product need |
| `problem_relations` (persisted "related problems") | if editorial/admin-curated relatedness becomes a requirement; query-time category/industry overlap covers it until then |
| `builders`, `builder_projects`, `builder_interests` | the dedicated Builder System phase, per explicit instruction |
| `problem_submissions` (separate from `problems`) | if duplicate volume grows enough that "N people described this" becomes a real credibility feature |

## 16. API Surface — implemented (Phase 4B), full list in API_DOCUMENTATION.md §4/§10.3

The shape below is what was actually built; see API_DOCUMENTATION.md for the authoritative, current list (request/response fields, filters). Endpoints involving `problem_validations` (`validate`/`need-solution`/`willing-to-pay`), `related` (computed-on-demand, still deferred — no consumer needs it yet), `feature`, and `merge` were **not** built this phase — see "Phase 4B implementation notes" above for why `feature`/`merge` specifically were deferred (their columns aren't even in the schema yet).

**Public:**
```
GET    /api/v1/problems                      list, published only — filters: search, category_id, industry_id, location_id, sort, pagination
GET    /api/v1/problems/{slug}                detail, published only, includes visible evidence
POST   /api/v1/problems                       submit (auth required) — synchronous save, async AI dispatch
POST   /api/v1/problems/{id}/report           auth required, published problems only
```

**Authenticated (own data) — under `/api/v1/my/problems`, not `/me/problems`** (consistent with the rest of this API never using `/me/*`):
```
GET    /api/v1/my/problems                    own submissions, any status
GET    /api/v1/my/problems/{id}
PUT    /api/v1/my/problems/{id}                owner only, only while draft/pending_review
DELETE /api/v1/my/problems/{id}                owner only, only while draft
POST   /api/v1/my/problems/{id}/submit         draft -> pending_review (see implementation note 5 above)
POST   /api/v1/my/problems/{id}/evidence       owner attaches evidence to their own problem
```

**Admin:**
```
GET    /api/v1/admin/problems                 filters: search, status, category_id, industry_id, location_id, sort
GET    /api/v1/admin/problems/{id}            full detail incl. raw_submission, admin_notes, evidence, reports
PUT    /api/v1/admin/problems/{id}            edit structured fields, any status
PUT    /api/v1/admin/problems/{id}/status     body: {status: published|rejected|archived, reason?} — whitelisted target, current-status-validated (ProblemService::transitionStatus())
GET/POST      /api/v1/admin/problems/{id}/evidence
PUT           /api/v1/admin/problems/{id}/evidence/{evidenceId}
PUT           /api/v1/admin/problems/{id}/evidence/{evidenceId}/status
GET           /api/v1/admin/problem-reports
GET           /api/v1/admin/problem-reports/{id}
PUT           /api/v1/admin/problem-reports/{id}/status
GET           /api/v1/admin/problems/{id}/ai-suggestions             latest completed job per request_type
POST          /api/v1/admin/problems/{id}/ai-suggestions             re-run structuring (new ai_jobs row)
POST          /api/v1/admin/problems/{id}/ai-suggestions/{field}/accept   operationalizes AI_ARCHITECTURE.md §5's "one-click accept"; field whitelisted to Problem::STRUCTURED_FIELDS
```

**Not built this phase, as originally noted:** comment endpoints, builder-interest endpoints, tag CRUD/assignment, any analytics/dashboard endpoint.

## 17. Frontend/Admin Module Structure — implemented (Phase 4B)

Follows the module conventions established in `PROJECT_ARCHITECTURE.md` §7 exactly — no new pattern introduced.

**Updated by the Phase 4A.1 refactor** (after this document was first written): API calls now belong in a module's Pinia store, not a `services/*.js` wrapper — see PROJECT_ARCHITECTURE.md §7.0/§7.2/§7.8. The structure below reflects that; a separate `problemService.js` should **not** be created unless it turns out to hold real logic beyond forwarding to the universal API function (§7.8, case B) — Problem submission/validation are not expected to need that.

**Nuxt (`frontend/app/modules/problems/`) — implemented:**
```
modules/problems/
  components/       ProblemCard.vue, EvidenceList.vue, SubmitProblemForm.vue
  stores/problems.js  fetchProblems, fetchProblem, submitProblem, reportProblem, fetchMyProblems,
                       fetchMyProblem, updateMyProblem, deleteMyProblem, submitForReview, addEvidence
```
No `validate`/`retractValidation` actions — `problem_validations` is out of scope this phase (see implementation notes above). Pages: `pages/problems/index.vue`, `pages/problems/[slug].vue`, `pages/problems/submit.vue`, `pages/account/problems/index.vue`, `pages/account/problems/[id].vue` — each thin, delegating to the store per `PROJECT_ARCHITECTURE.md` §7.1. List filters and the currently-viewed problem stay page-local, exactly as predicted.

`SubmitProblemForm.vue` and the category/industry filters on `pages/problems/index.vue` consume `stores/common.js`'s `fetchCategories()`/`fetchIndustries()` — no Problem-specific data was added to `common.js`.

**Admin (`admin/src/modules/problems/`) — implemented:**
```
modules/problems/
  stores/problems.js   list/detail/moderation state + actions: fetchProblems, fetchProblem, updateProblem,
                        updateStatus, addEvidence, updateEvidenceStatus, fetchAiSuggestions,
                        runAiSuggestions, acceptAiSuggestion — confirm:true on publish/reject/archive and
                        on hiding evidence, matching the status-toggle pattern already used for
                        Users/Categories/Industries/Locations
  views/            ProblemsList.vue, ProblemDetail.vue (the review screen, ADMIN_MODULES.md §3)
  components/       ProblemRawSubmission.vue, ProblemStructuredData.vue, ProblemAiSuggestions.vue,
                     ProblemEvidenceList.vue, ProblemReportsList.vue, ProblemModerationPanel.vue
modules/reports/
  stores/reports.js     the cross-problem /admin/problem-reports queue — separate from problems.js
                         because it's not scoped to one problem being reviewed
  views/ReportsList.vue
```
`ProblemDetail.vue` was split into six sub-components from the start, exactly as recommended — it stayed a thin orchestrator (fetch on mount, render each sub-component) rather than growing into one large file. `OpportunityScorePanel.vue` was not built — the score columns it would show don't exist yet (§12, still correctly deferred). `components/ui/StatusBadge.vue`/`Pagination.vue` are reused as-is for the problems and reports lists.

## 18. Important Architectural Decisions (summary)

1. One `problems` table holds both raw input and structured fields; `raw_submission` is write-once. A separate submissions entity is deferred, not rejected outright.
2. Single nullable FK each for category/industry/location — many-to-many is what `tags` is for, not a pattern to repeat three more times.
3. One `status` column is the whole lifecycle *and* the moderation state; `visibility` is deferred; abuse reports are independent of status.
4. `problem_validations` is one table with a `type` column, not three tables or three booleans — because signals are independent facts a user asserts over time.
5. AI output never touches `problems` columns directly (unchanged, validated). Confidence lives in JSON, not a column, because its shape isn't uniform across request types.
6. Duplicate handling needs exactly one new column (`duplicate_of_id`); "possible duplicate" and "related" don't need persisted tables at all.
7. `opportunity_score` and `view_count` are deliberately excluded from CORE NOW — both are real future needs, but adding their storage before anything populates them is premature.
8. Problem needs the two-Resource (public/admin) pattern Users established, not the single-Resource pattern Categories/Industries/Locations established — because raw submissions and moderation data are genuinely sensitive, not just inconvenient to expose.
