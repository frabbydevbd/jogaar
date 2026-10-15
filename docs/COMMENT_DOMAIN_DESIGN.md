# Jogaar Bangladesh — Comment Domain Design

**Status: IMPLEMENTED (Phase 5.20).** Written as an architecture-review-only document in Phase 5.19, giving `problem_comments` the same design-review rigor every other domain (Problem, Solution, Builder, Solution Feedback, Problem Opportunity) got before its own implementation phase — re-examining `docs/DATABASE_DESIGN.md` §4's bare `problem_comments` sketch against this project's actual established conventions, not carrying its original column choices forward unexamined. Phase 5.19 left two open questions (public identity, §8/§12; orphaned-vs-cascaded reply deletion, §9/§12); both were resolved by explicit user decision on 2026-10-03 (recorded in `docs/ROADMAP.md`) and built exactly as specified in Phase 5.20 — see §13 for the as-shipped MVP scope.

## 1. Purpose / Current Context

**Nothing exists today.** No `problem_comments` table, model, endpoint, or UI anywhere in the codebase. `docs/PROBLEM_DOMAIN_DESIGN.md` §4 named it explicitly and deferred it from the start: *"Comment | deferred | not in the product's core loop (submit→validate→evidence→builder); see §16"*, and §15's Deferred table: *"`problem_comments` | a Community/Engagement phase — not part of the core validation loop."* Nothing in any of the four implementation phases since (Problem Validation, Builder, Solution, Solution Feedback) has changed that assessment — comments remain outside the core submit → validate → evidence → builder → solution loop this platform has built end-to-end.

**Why review it now, if nothing has changed?** Not because new evidence of need has appeared — none has — but because Phase 5.19 was explicitly scoped to give the sketch the same design rigor every other domain received, so that *if* a future phase is ever authorized to build it, the reasoning is already done and reconciled with this project's actual conventions, rather than an implementer reaching for `docs/DATABASE_DESIGN.md`'s seven-year-old Phase-0 column list (which itself, per that doc's own §12, assumed soft-delete-with-history and denormalized counters — both since abandoned project-wide, see §9/§13 below). This document does not claim comments are now justified; it only makes the design decisions explicit and ready, the way `docs/PROBLEM_OPPORTUNITY_DESIGN.md` did for opportunity scoring without recommending it be built.

## 2. Who Can Comment

**PROPOSED: authenticated users only, on published problems only** — mirroring every other Problem-child feature's rule exactly. `problem_validations` requires `published` (`docs/PROBLEM_VALIDATION_DESIGN.md` §10), `problem_builders` commitments only exist on published problems (§4's own workflow), and `solution_feedback`/`solution_signals` require a published Solution (`docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §7). There is no precedent anywhere in this codebase for a guest-writable table, and no reason for comments to be the first. A draft/pending/rejected/archived problem's existence is already never public — a comment on one would either be invisible (harmless but pointless) or a visibility leak (a real problem) if the enforcement were ever inconsistent, so gating at `published` only, server-side, in the service layer (not just the UI), is the only defensible rule — exact same server-side-gate discipline `ProblemValidationService::create()` and `ProblemBuilderService::create()` already apply.

## 3. Self-Commenting

**PROPOSED: allowed, no special-casing** — reasoned from first principles, not copied from either precedent without checking whether its reasoning transfers.

The litmus test this project has applied consistently (confirmed across all three existing self-action rulings) is: *does the self-action inflate or corrupt a metric that's specifically meant to represent independent third-party response?*

- `problem_validations` blocks self-validation because the three signals exist to measure demand *independent of the submitter*, who the platform already knows has the problem via `raw_submission` — counting them again would double-count a fact already captured (`docs/PROBLEM_VALIDATION_DESIGN.md` §9).
- `problem_builders` allows self-building because "the owner also builds their own fix" corrupts no aggregate — it's a legitimate, common real-world pattern (`docs/BUILDER_DOMAIN_DESIGN.md` §6).
- `solution_signals`/`solution_feedback` block self-signaling/self-feedback by direct analogy to validation, not to building, because the four structured signals measure third-party validation of the Solution's value (`docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §8).

Comments carry no structured signal and feed no aggregate this platform treats as a demand or validation metric (§7 below explicitly rules out a "comment count" being used that way). A problem's own owner replying to a commenter, clarifying a detail, or answering a question is exactly as legitimate and expected as an owner building their own solution — arguably more so, since public Q&A threads on the submitter's own content are a completely normal pattern (GitHub issues, forum threads, etc.), not an edge case to guard against. There is no metric here for self-commenting to corrupt, so the Builder reasoning applies, not the Validation one. **If a future phase ever attaches a derived signal to comment activity** (e.g., "N comments" surfaced as an engagement/interest proxy the way `PROBLEM_OPPORTUNITY_DESIGN.md` discusses for validations), that would be the trigger to revisit this — not before.

## 4. Nesting

**PROPOSED: one level of replies only — a comment, and replies to that comment, no deeper.** Not flat (comments alone forecloses direct Q&A — "replying to a specific point" is a normal, expected pattern once conversation exists), and not a full arbitrary-depth tree.

The old sketch's `parent_id` (nullable FK→`problem_comments.id`) technically permits infinite nesting with no extra schema — but permitting a shape isn't the same as it being the right default, and this project has repeatedly rejected "richest option available" as a justification on its own (e.g. `docs/BUILDER_DOMAIN_DESIGN.md` §5 rejected a 4-state commitment machine in favor of one boolean-shaped fact specifically because nothing in the current product surface needed the richer shape). The same reasoning applies here: a deeply nested tree needs UI investment (collapse/expand, indentation levels, "show N more replies") this project has never built anywhere, and there is no evidence — because comments don't exist yet — that problem discussions need more than "a top-level point, and direct responses to it." One level of replies is the cheapest structure that actually supports real conversation (a question and its answer) without inheriting a UI-complexity commitment nothing has asked for. Enforced the same way the Category hierarchy caps at two levels: not in the schema (the FK still just points at `problem_comments.id`, matching the sketch), but in the service layer — a reply's `parent_id` must reference a comment with `parent_id IS NULL`, exactly the "parent must itself be root" rule `StoreCategoryRequest`/`UpdateCategoryRequest` already enforce for category nesting (`docs/DATABASE_DESIGN.md`'s categories sketch, implemented).

## 5. Edit / Delete

**PROPOSED: an author may edit or delete their own comment, no time limit, in place (no edit history).**

- **Edit**: in-place update of `body` only — never `problem_id`, `user_id`, `parent_id`, or `status`, the identical "never accept these fields" discipline `UpdateProblemRequest`/`UpdateFaqRequest` etc. already apply to every other content-update endpoint in this codebase. No time limit is proposed — this project has never gated an edit window on any other table (a Solution's own fields are editable while `draft`/`rejected` with no time constraint, per `docs/SOLUTION_DOMAIN_DESIGN.md`), and inventing a novel time-boxed-edit rule with no existing precedent would be exactly the kind of unrequested enrichment §"Rules" for this phase warns against replicating.
- **Delete**: see §9 — hard delete, by the author of their own comment.
- **No edit history/versioning** — nothing in this codebase persists a content-edit history anywhere (Problems, Solutions, CMS pages all overwrite in place), and comments have no reason to be the first.

## 6. Moderation

**PROPOSED: `visible`/`hidden` — the exact two-state shape `problem_evidence.status` and `solution_feedback.status` already use, not the old sketch's three-state `visible|hidden|flagged`.**

The sketch's `flagged` state doesn't survive scrutiny once compared against what `flagged` would actually represent: either (a) a signal that a comment needs admin attention — which is precisely what a report mechanism exists to produce (§7 below), making `flagged` a redundant, parallel notification channel for the same fact a report row already carries, or (b) an intermediate moderation state between visible and hidden — but no other Problem-child table in this codebase has ever needed a three-state moderation lattice; `problem_evidence` and `solution_feedback` both settled on the same binary `visible`/`hidden`, and `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §11 explicitly frames that binary as *"deliberately the lightest viable lever, matching this project's own 'minimal viable moderation, escalate only with evidence' discipline."* A comment being hidden by an admin (for spam, abuse, off-topic content, whatever the actual moderation need turns out to be) is functionally identical to evidence or feedback being hidden — there's no case made anywhere in the old sketch or in this platform's actual moderation history for a comment needing a richer lattice than either of its two closest siblings. `problem_reports.status`'s three states (`open`/`reviewed`/`dismissed`) exist for a fundamentally different reason — that table tracks the *lifecycle of a report itself* (has it been looked at yet), not the visibility of the reported content — so it isn't a counter-precedent for a three-state comment status either.

## 7. Reporting

**PROPOSED: deferred — no dedicated comment-report mechanism in this phase, and `problem_reports` is not extended to cover it.**

This is the exact question `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §11 already answered for a structurally identical case (a new user-generated content table needing a report path), and the same reasoning transfers without modification: *"`problem_reports` must not be blindly reused (different entity, and this project has already rejected polymorphism once, for evidence, for the same underlying reason — no second entity needing the identical shape yet). Building a parallel [...] table now, before any real [...] content exists to generate real abuse, repeats the exact premature-infrastructure mistake this project has declined at every prior phase gate."* `ProblemEvidence`'s own migration comment states the founding version of this rule directly: *"Not polymorphic: evidence is specifically about problems, there's no current second entity that needs 'evidence.'"* Comments are a third case of the same pattern — a dedicated `problem_comment_reports` table (or a polymorphic `reportable_type`/`reportable_id` generalization of `problem_reports`) is premature infrastructure for content that doesn't exist yet to generate real reports. **Interim mechanism**: the admin `visible`/`hidden` toggle (§6) is the same lightest-viable lever Solution feedback relies on in the interim. **Explicit future trigger**: build a dedicated report mechanism once real comment volume exists and the admin hide-lever alone proves insufficient — an evidence-gated escalation, identical to Solution Feedback's own stated trigger, not a scheduled one.

## 8. Visibility / Privacy

**PROPOSED: a commenter's identity is public, attributed by name on their comment — the Builder precedent, not the Validator precedent — but this needs its own first-principles justification, not a borrowed one.**

The two existing precedents point opposite directions and neither is a free pass:
- `problem_validations` keeps identity private because a validator's signal is a private opinion feeding a public *aggregate* — there's no upside to naming them and a real downside (a mildly personal admission), per `docs/PROBLEM_VALIDATION_DESIGN.md` §12.
- `problem_builders` shows identity publicly because the entire point of commitment is to *be seen* — `docs/BUILDER_DOMAIN_DESIGN.md` §7 ties this directly to "Builder Discovery" being a named platform purpose.

A comment is neither of those things. It isn't a private opinion aggregated into a count (there's nothing to aggregate — see §3's confirmation that no comment-derived metric exists), and it isn't a self-promotional act the way a builder commitment is. It's closest in shape to `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §10's own free-text feedback case, which explicitly reconciled the same two precedents and landed on a **third, middle posture**: feedback text public, author identity anonymous-to-public but visible to the owner and admin, reasoned because *"feedback can be critical of someone's product — real reputational stakes for the feedback author if their name is permanently attached to public commentary about someone else's business."*

Comments are argued here to land differently from feedback, for a reason specific to comments: **a comment thread is inherently conversational and already implies visible participants** — a reply makes no sense addressed to an anonymous "someone." Solution feedback is a one-shot, drive-by opinion ("I used this, here's my take") where anonymity protects the author from a permanent public record tied to one piece of commentary about someone else's business; a comment thread is an ongoing, multi-party discussion where hiding identity would make the thread itself illegible (who's replying to whom, is this the fourth message from the same anonymous person or four different people). This is a genuine, structural difference from feedback, not an assumed one — it's why forums, issue trackers, and every comment system this platform's users will recognize show names. **Recommendation: public name attribution**, same minimal `{id, name}` shape `problem_evidence`/`problem_builders` already use for their own attribution (`docs/BUILDER_DOMAIN_DESIGN.md` §7's own tightening: no extra profile fields, no email). Flagged explicitly as the one recommendation in this document furthest from a clean precedent match — see §12 Open Questions.

## 9. Soft Delete vs. Hard Delete

**PROPOSED: hard delete — a deliberate, explicit deviation from the old sketch's `deleted_at` column, and from `docs/DATABASE_DESIGN.md` §12's original design note.**

The old sketch's `deleted_at` traces directly to `docs/DATABASE_DESIGN.md` §12: *"Soft deletes (`deleted_at`) are used on `problems` and `problem_comments` only — content that benefits from moderation/undo history."* That note predates every implementation phase this project has actually run. What's shipped since establishes a consistent, opposite pattern: **`SoftDeletes` is used on exactly one table, `problems` itself**, and for a narrow, specific reason — `docs/PROBLEM_DOMAIN_DESIGN.md` §14: *"`deleted_at` (soft delete): owner-initiated removal of their own, never-published draft. No public history exists to preserve."* Every Problem/Solution-*child* content table built since — `problem_evidence`, `problem_reports`, `problem_validations`, `problem_builders`, `solution_signals`, `solution_feedback` — uses either hard delete or a `status` string for moderation, and explicitly not `SoftDeletes`. `problem_validations`' own reasoning (`docs/PROBLEM_VALIDATION_DESIGN.md` §3/§5) generalizes cleanly: *"there is no product requirement to preserve a trace of a retracted signal, so a soft-delete/status flag would be complexity with no consumer."* Comments are a child content table, not a root entity, and nothing about a deleted comment needs to be recoverable or auditable that a hidden comment (§6) doesn't already cover for the *moderation* case. **The two real deletion paths are distinct and both already have a mechanism**: an author removing their own comment is a hard delete (mirrors `solution_feedback`'s author-delete precedent exactly — `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §6: *"the author can remove their own feedback entirely (hard delete; feedback carries no independent product value once its author disowns it)"*); an admin removing a comment for moderation reasons is the existing `visible`→`hidden` toggle (§6), never a delete at all. `deleted_at` would be a third mechanism duplicating one of these two for no added benefit — the same "complexity with no consumer" verdict Validation reached.

**RESOLVED 2026-10-03 (explicit user decision, recorded in `docs/ROADMAP.md`), implemented Phase 5.20**: deleting a top-level comment cascades the delete to its replies — enforced at the DB level (`parent_id`'s `cascadeOnDelete()` on the foreign key), never an application-level loop over replies that could leave orphans on a failure partway through. This was the one genuinely unresolved wrinkle this document flagged rather than deciding unilaterally; it is no longer open.

## 10. Reporting → Notification Interaction

**Flagged, not designed.** `docs/API_DOCUMENTATION.md` §8 lists `GET /notifications`, `POST /notifications/{id}/read`, `POST /notifications/read-all` as **not implemented yet** — nothing exists to connect to. If Notifications is ever built, "someone replied to your comment" or "your comment was hidden by a moderator" are the obvious future hooks, exactly the kind of cross-domain trigger a Notifications system would naturally consume — but designing that interaction now, against an unbuilt consumer, would be exactly the "structure with no consumer" anti-pattern this project has rejected at every other phase gate (`docs/BUILDER_DOMAIN_DESIGN.md` §3's framing of `role=builder`/a profile table before a concrete need existed). No commitment made here beyond naming the hook.

## 11. API / Frontend / Admin Shape (conceptual only)

Not implemented in this phase. Conceptual shape only, for a future implementation phase to use as a starting point — mirroring how every prior design doc's own "not implemented" API section is written.

**Public API** (conceptual):
- `GET /api/v1/problems/{id}/comments` — unpaginated (matches `ProblemEvidenceService::listForProblem()`'s own precedent), top-level comments with their replies nested, `visible`-only.
- `POST /api/v1/problems/{id}/comments` — `{body, parent_id?}`; `published` problem only (404 otherwise, matching every other Problem-child endpoint's not-found-not-forbidden convention); `parent_id`, if given, must reference a `visible`, top-level (`parent_id IS NULL`) comment on the same problem.
- `PUT /api/v1/problems/{id}/comments/{commentId}` — author only, `{body}` only.
- `DELETE /api/v1/problems/{id}/comments/{commentId}` — author only, hard delete (§9).

**Admin API** (conceptual):
- `GET /api/v1/admin/problems/{id}/comments` — all statuses, visibility into hidden comments for review.
- `PUT /api/v1/admin/problems/{id}/comments/{commentId}/status` — `{status}` (`visible`\|`hidden`), same shape as `problem_evidence`'s own status-toggle endpoint.

**Frontend** (conceptual): a comment section on the Problem detail page, below the existing Solutions section — a simple list with a reply affordance one level deep, a comment form for authenticated users, an edit/delete action visible only on the viewer's own comments (mirrors `is_own_problem`'s viewer-relative-only pattern from `ProblemResource`, never exposing another user's ownership state).

**Admin frontend** (conceptual): a read-only comment list on the Problem detail screen (mirrors `ProblemBuilders.vue`'s visibility-only pattern — no remove/edit action, just a hide/unhide toggle), consistent with `docs/BUILDER_DOMAIN_DESIGN.md` §11's precedent for a supply-side visibility panel with no richer moderation UI than a toggle.

## 12. Open Questions (flagged for the user, not resolved unilaterally)

1. **Public identity (§8)** — **RESOLVED 2026-10-03** (explicit user decision, recorded in `docs/ROADMAP.md`): a commenter's identity is shown publicly by name. Implemented Phase 5.20.
2. **Orphaned replies on top-level delete (§9)** — **RESOLVED 2026-10-03** (explicit user decision, recorded in `docs/ROADMAP.md`): hard-deleting a top-level comment cascade-deletes its replies (not an orphaned "[deleted]" placeholder), enforced at the DB level. Implemented Phase 5.20.
3. **Whether comments should ever be taggable/associated with a specific evidence item or validation signal** — still open, not raised in the old sketch, not raised in this review; flagged only because it's the kind of cross-domain linkage question that tends to surface once implementation actually starts. Not addressed by Phase 5.20 — no such linkage exists in the shipped schema.

## 13. Recommended MVP Scope (for a future implementation phase)

If and when this domain is authorized for implementation:
- `problem_comments` table: `id`, `problem_id` (FK, `cascadeOnDelete`), `user_id` (FK, no explicit `onDelete` — matches `problem_evidence.user_id`/`problem_reports.user_id`/`problem_validations.user_id`'s established convention, since users are deactivated not deleted), `parent_id` (nullable, self-referencing FK, enforced-in-service one-level cap), `body` (text), `status` (string, default `visible`, `visible`\|`hidden` — §6), `created_at`/`updated_at`. **No `deleted_at`** (§9).
- `Comment` model (or `ProblemComment`, matching the table name) with `STATUS_VISIBLE`/`STATUS_HIDDEN` constants, a `scopeVisible()`, and `parent()`/`replies()` relations.
- `CommentService`: `create()` (published-only, self-comment allowed, one-level parent validation), `update()` (author-only, `body` only), `delete()` (author-only, hard delete), `updateStatus()` (admin-only, visible/hidden toggle), `listPublic()` (published problem, visible-only, top-level + nested replies).
- Public + admin endpoints per §11's conceptual shape.
- Frontend comment section + admin read-only panel with a hide/unhide toggle, per §11.

## 14. Deferred (explicit list)

- A dedicated comment-report mechanism (§7) — interim: admin `visible`/`hidden` toggle only.
- Any connection to Notifications (§10) — flagged only, not designed, pending that system existing at all.
- Edit history/versioning (§5) — comments overwrite in place, same as every other editable content table in this codebase.
- A three-state or richer moderation lattice (§6) — `visible`/`hidden` only.
- Nesting beyond one level (§4).
- A time-limited edit window (§5) — no precedent anywhere else in this codebase for one.
- Any comment-derived metric, count, or signal feeding Problem Opportunity intelligence — would reopen the self-commenting question (§3) if ever proposed.
