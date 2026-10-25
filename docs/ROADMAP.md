# Jogaar Bangladesh — Roadmap & Remaining Work

**Purpose of this file**: a single, living reference of what's built, what's
left, and in what order to build it. When starting a new work session, read
this file first, pick the next unstarted item (top of §2, unless the user
names a different one), and write a Phase prompt in the same style as
§3/§4 below. After a phase's final report comes back and is verified, update
§1/§2 here in the same commit/session — this file must never drift from
reality the way an unread doc would.

Last updated: 2026-10-03, after Phase 5.19 (Design Review: Comments & Tags —
docs-only, no code). First git commit `decf853` covers through Phase 5.11;
Phases 5.12–5.19 are separate commits on top of it.

---

## 1. What's actually done (verified, not just documented)

| Domain | Backend | Public frontend | Admin UI |
|---|---|---|---|
| Auth (register/login/logout, session cookie, password reset) | ✅ (incl. 5.14) | ✅ (5.7, 5.14) | ✅ (Phase 5.10, incl. router guard) |
| Categories / Industries / Locations (reference data) | ✅ CRUD | ✅ (5.13) `/categories` list + all three `/[slug]` detail pages, hierarchy-inclusive problem lists | ✅ CRUD |
| Problem (submit, draft→published lifecycle, evidence, reports) | ✅ | ✅ | ✅ moderation |
| Problem Validation (`have_problem`/`need_solution`/`willing_to_pay`) | ✅ | ✅ | n/a (public aggregate only) |
| Problem Builder ("I'm building this") | ✅ | ✅ | ✅ read-only visibility |
| Problem Discovery (search/filter/sort/pagination on `/problems`) | ✅ bilingual, AND-of-words | ✅ | ✅ (own filter set) |
| Global Search (`/search`, cross-entity) | ✅ (Phase 5.11) | ✅ (Phase 5.11) | ❌ not built |
| Solution (CRUD, workflow: draft→pending→published/rejected/archived) | ✅ (5.1–5.2) | ✅ (5.3) | ✅ (5.9) |
| Solution Signal (`interested`/`would_use`/`used`/`would_pay`) | ✅ (5.5–5.6) | ✅ (5.8) | ✅ read-only summary (5.9) |
| Solution Feedback (qualitative, visible/hidden moderation) | ✅ (5.5–5.6) | ✅ (5.8) | ✅ hide/unhide (5.9) |
| Problem Intelligence (admin-only `unique_validators`/`multi_signal_count`, dynamic, no score) | ✅ (5.12) | n/a (deliberately not public) | ✅ shown in `ProblemModerationPanel.vue` |
| Admin Dashboard (live KPIs, no cache/analytics table) | ✅ (5.15) | n/a | ✅ (5.15, admin `/`) |
| Builder Directory (minimal, no profile table) | ✅ (5.16) `GET /builders`, `/builders/{id}` | ✅ (5.16) `/builders`, `/builders/[id]` | n/a |
| CMS Pages (`cms_pages`, admin CRUD) | ✅ (5.17) | ✅ (5.17) `/how-it-works`, `/pages/[slug]` | ✅ (5.17) |
| FAQ (`faqs`, admin CRUD) | ✅ (5.17) | ✅ (5.17) `/faq` | ✅ (5.17) |
| Problem `is_featured` (toggle, homepage section, public filter) | ✅ (5.18) | ✅ (5.18) homepage Featured section + `?is_featured=1` | ✅ (5.18) |
| Problem `duplicate_of_id` (merge-into-duplicate, pending_review only) | ✅ (5.18) | n/a (merged problem archives, 404s like any archived problem) | ✅ (5.18) |
| SEO defaults + GA4 / GTM / Meta Pixel (admin-managed `settings` table, see `docs/SEO_AND_TRACKING_DESIGN.md`) | ✅ (5.38) `GET /site-settings`, admin `GET/PUT /admin/site-settings` | ✅ (5.38) global head + homepage JSON-LD + SPA page views + 4 conversion events | ✅ (5.38) `/site-settings` |

Full backend test suite: 486/486 passing as of Phase 5.18. Pint clean.
Commit history: `decf853` (root, through Phase 5.11), then one commit per
phase from 5.12 through 5.18 — keep this one-commit-per-phase convention.

---

## 2. What's left — ranked, with why and rough size

This list is ordered by what most blocks the product from being genuinely
usable end-to-end, not strictly by the lifecycle diagram's left-to-right
order. Re-rank if priorities change, but keep the table updated.

### 2.1 High priority — real gaps a live product can't skip

1. ~~**Real AI provider**~~ — **DROPPED (user decision, 2026-10-15)**. AI
   is not needed for this product. The whole AI structuring pipeline
   (`ai_providers`/`ai_jobs`/`ai_logs`, `StubAiProvider`, the queued job,
   the admin suggestion panel and its endpoints) was removed; problems are
   structured by owner/admin edits only. Do not propose AI features again
   unless the user brings it up.

2. ~~**Password reset flow**~~ — **DONE (Phase 5.14)**. Laravel's built-in
   Password broker, `/forgot-password` + `/reset-password` pages, reset
   link points at `FRONTEND_URL` (via `ResetPassword::createUrlUsing()`),
   enumeration-safety verified (byte-identical response for a real vs.
   nonexistent email). Real SMTP delivery is ready (Phase 5.35): send
   deferred past the response (no timing leak, no 500 on SMTP failure),
   `MAIL_TIMEOUT`, and `php artisan mail:test` — only provider
   credentials in `.env` remain, see `DEPLOYMENT.md` §5.

3. ~~**Category/Industry/Location public detail pages**~~ — **DONE
   (Phase 5.13)**. `/categories` list + `/categories/[slug]`,
   `/industries/[slug]`, `/locations/[slug]` all built, backend-only phase
   needed no backend changes. Hierarchy-inclusive problem lists confirmed
   live (a root category/division page shows its children's problems too).
   `/search`'s links to these three types now point at the real pages
   instead of the `/problems?...=id` fallback — closes §2.2 item 8 below
   automatically, no separate follow-up needed.

4. ~~**Homepage completeness**~~ — **DONE** (built up across Phases
   5.18–5.31; verified 2026-10-15 against `frontend/app/pages/index.vue`
   and a live SSR render). `/` now has: hero with real stats (published
   problem/solution/builder totals from each list endpoint's
   `meta.total`, builder initials) and the top 4 root categories as
   links; How It Works; a Can You Solve This? / Weekly Challenge
   spotlight (rendered only while one is active); a "This Week on
   Jogaar" 4-tile Problem Pulse summary linking to `/problem-pulse`;
   up to 10 problems (featured first, then latest); Recent Solutions;
   an FAQ preview; a final CTA. All SSR-fetched, every number from a
   real public endpoint. **"Trending" is deliberately not built** — not
   a gap: `docs/PROBLEM_OPPORTUNITY_DESIGN.md` §6 and
   `docs/PROBLEM_PULSE_DESIGN.md` reject a ranking/trending surface;
   Problem Pulse (recency, not score) is the intended substitute.
   `docs/FRONTEND_ROUTES.md` §2's `/` row already describes the current
   state.

### 2.2 Medium priority — real product value, not blocking

5. ~~**Problem Intelligence / Opportunity Score**~~ — **DONE (Phase 5.12)**.
   Scope was deliberately narrow per the design doc's own conclusion:
   `unique_validators`/`multi_signal_count`, admin-only, dynamic, no
   persisted score. Still fully deferred per that same doc (do not build
   without new evidence): any formula/weighted score, budget aggregation,
   velocity/trend metrics, segmented dashboards, public exposure, demand-
   based sort.

6. ~~**Admin Dashboard**~~ — **DONE (Phase 5.15)**. `GET /api/v1/admin/
   dashboard`, admin `/` now renders it directly (no more redirect to
   `/problems`). Live-computed only: user/problem/solution counts by status,
   validated-problem/unique-builder counts (double-counting-safe, same
   discipline as Phase 5.12), top 5 categories/locations by published-
   problem count. Still deliberately deferred, same reasoning as before:
   page views, submission/validation time-series trends, a "trending
   problems" list, `analytics_daily_stats`, any caching layer.

7. ~~**Builder Domain — Phase 2 (Directory)**~~ — **DONE (Phase 5.16)**.
   User explicitly chose the minimal option: `/builders` (list) +
   `/builders/[id]` (detail), derived entirely from existing `User`+
   `problem_builders` data, no new table. `{id, name, commitment_count}`
   is the privacy ceiling (verified by negative test); a builder's detail
   page only ever shows their *published* problems. **Review caught and
   fixed one real issue before acceptance**: the list was initially ordered
   by `commitment_count DESC` (a de facto leaderboard, exactly what the
   design doc's own discipline rules out) — corrected to alphabetical-by-
   name. Still explicitly NOT built, by design: profile fields (bio/skills/
   portfolio), a "become a builder" role/flow, a verified badge, any
   ranking/"top builders" framing, admin-side directory changes.

8. ~~**Global Search polish**~~ — the Category/Industry/Location link fix is
   **DONE** (Phase 5.13, see item 3 above). Still open, deliberately
   deferred, not urgent: no admin-side search, no Solutions in results.

### 2.3 Lower priority — real but not urgent

9. ~~**CMS pages / FAQ**~~ — **DONE (Phase 5.17)**. `cms_pages`/`faqs`
   tables (plain-string `status`, deliberately deviating from
   `docs/DATABASE_DESIGN.md` §10's original enum/boolean sketch to match
   this project's actual convention), full admin CRUD mirroring Category's
   module, and `/how-it-works`, `/faq`, `/pages/[slug]` public pages (SSR).
   Seeded with 4 real pages + 6 real FAQs about this platform. The
   `settings` key-value table from the same §10 sketch is a separate,
   still-unbuilt concern — not part of this.

10. **Notifications** (`docs/API_DOCUMENTATION.md` §8,
    `docs/DATABASE_DESIGN.md` §8) — `User` has Laravel's `Notifiable` trait
    but it's inert; no `notifications` table, no notification classes, no
    `/account/notifications` page. Needs a first real trigger event to be
    worth building (e.g. "your problem was published," "someone gave your
    solution feedback") — pick one trigger, not the whole system, when this
    is tackled.

11. **Comments** — design review **DONE (Phase 5.19)**, both open questions
    **CONFIRMED by the user (2026-10-03)**: (1) public name attribution —
    confirmed, build as recommended in `docs/COMMENT_DOMAIN_DESIGN.md` §8;
    (2) deleting a top-level comment **cascade-deletes its replies** (not
    the doc's alternative "[deleted] placeholder" option) — this overrides
    nothing else in the doc, just resolves its one explicitly-open §9/§12
    wrinkle. **Ready for an implementation Phase prompt** — no remaining
    open question blocks it.

12. ~~**Tags**~~ — design review **DONE (Phase 5.19)**, see
    `docs/TAG_DOMAIN_DESIGN.md`. **Conclusion: "not yet," CONFIRMED by the
    user (2026-10-03)** — no evidence the three existing filter dimensions
    (category/industry/location) are insufficient. The doc still works
    through every design question (admin-curated only, dynamic usage count
    not a denormalized column, Problems-only not polymorphic, merge
    deferred until duplicates exist) so a future phase can implement
    straight from it once real evidence of discovery-need actually
    appears. **Do not schedule an implementation phase for Tags unless the
    user presents that evidence** — this has now been asked and confirmed
    once; don't re-ask on every session, just don't build it unprompted.

13. **Solution Feedback Adoption — future analytics/reporting** (everything
    in `docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md` §21: outbound click
    tracking, verified usage, revenue, traction scores, a dedicated report
    mechanism, owner replies) — every one of these is explicitly deferred by
    that document's own reasoning, pending real usage volume. Don't build
    ahead of evidence.

14. ~~**Problem feature/merge admin actions**~~ — **DONE (Phase 5.18)**.
    `is_featured` paired with a real consumer (homepage Featured section +
    `?is_featured=1` public filter — published-only, never a ranking
    boost) so it isn't a column nothing reads. `duplicate_of_id` +
    "Merge into Duplicate" admin action, valid only from `pending_review`,
    rejects self-merge/nonexistent-canonical/duplicate-chains, archives
    the duplicate. Still explicitly NOT built: a redirect from a merged
    problem's old slug to its canonical, an autocomplete picker for the
    canonical, any similarity-based duplicate suggestion, a "Trending" section.

15. ~~**AI provider management screen**~~ — **DROPPED** along with item 1
    (2026-10-15).

### 2.4 Explicitly not on this list (by design, not oversight)

Per their own design docs, these are deliberately deferred pending real
evidence/volume, not simply "not done yet" — don't schedule them without a
concrete trigger event occurring first: Solution search/browse page,
multi-builder collaboration on a Solution, a persisted/weighted opportunity
score, an external search engine (Meilisearch/etc.), `MATCH...AGAINST`
FULLTEXT search, analytics_events infrastructure, revenue/transaction
tracking.

---

## 3. Working convention for the next phase

Numbering continues from **Phase 5.12**. Each phase prompt should, like every
prior one in this project:

1. Name the exact docs to read first, and the exact existing files to mirror
   (a reference implementation, not "figure it out").
2. State an explicit out-of-scope list.
3. Require a final report in the same lettered-section format used since
   Phase 5.5 (A. Summary … through Deviations/conflicts).
4. End with `STOP after Phase 5.<n>.`

When a final report comes back:
1. Spot-check its concrete, falsifiable claims against the real repo
   (run the test suite, grep for the files/routes/bindings it names) —
   don't just trust the prose.
2. Flag anything that doesn't check out or any deviation worth the user's
   attention, but don't relitigate a reasonable judgment call the agent
   already justified.
3. Update §1/§2 of this file to reflect the new state.
4. Propose the next item from §2 (top of its priority tier, unless the user
   has a preference), with a fresh Phase prompt ready to hand off.

## 4. Suggested next item

As of Phase 5.17, everything in §2.1 (High priority) and §2.2 (Medium
priority) is done (the Real AI Provider, §2.1 item 1, was dropped
entirely on 2026-10-15). Remaining work is §2.3 (Lower priority):
Notifications, Comments, Tags, the Problem feature/merge admin action.
Notifications is the most natural next pick — it's the first one with a
concrete design note already ("pick one trigger, not the whole system") —
but Comments and Tags each need their own short design pass before code,
same as this file's working convention already requires. Don't draft a
Phase prompt for any of these until the user picks one.
