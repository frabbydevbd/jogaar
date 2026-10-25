# Jogaar Bangladesh — Shareable Social Cards Design

**Status: IMPLEMENTED.** A presentation layer over existing public data — branded 1200×630 PNG images + correct Open Graph/Twitter Card metadata + a reusable share-button row, for the five approved card types.

## 1. Audit (performed before any code was written)

- **SEO/meta**: `useSeoMeta`/`useHead` with a self-referencing canonical is already the established pattern (`pages/problems/[slug].vue`, `pages/solutions/[slug].vue`, `pages/can-you-solve-this.vue`, `pages/weekly-challenge.vue`, `pages/problem-pulse.vue`) — but **no page anywhere had `ogImage`/`twitterCard`/`ogType` set**, and two of the five (`problems/[slug].vue`, `solutions/[slug].vue`) didn't even have `ogTitle`/`ogDescription`. Confirmed via direct audit, not assumed.
- **Share functionality**: none exists anywhere — every "share" grep hit in the codebase was an unrelated word match (`shared data`, `shared with`, etc.), not a share button.
- **Image/storage capabilities**: no image-generation Composer package installed (no Intervention Image, no Spatie image tools). **PHP's `gd` and `imagick` extensions are both already available** in this environment (confirmed via `php -m`) — no new package needed at all. No Node-side image-generation module (`nuxt-og-image`, Satori, etc.) installed either, and installing one would itself be exactly the "large image-generation package" the task explicitly warned against pulling in.
- **Storage**: the `public` disk (`storage/app/public`, local driver) already exists and is already used for real uploaded files (`problem-evidence/`, `avatars/`) — reused as-is for generated card caching, no new disk/config.
- **Queue**: `QUEUE_CONNECTION=sync` project-wide, no Redis — confirmed (again) via the same audit every prior phase (Analytics, Problem Pulse) already did. GD generation of this card (a handful of `imagettftext`/`imagefilledrectangle` calls) measured in the sub-millisecond-to-low-single-digit-millisecond range while building this — nowhere near expensive enough to justify introducing a queue "because it sounds scalable," per the task's own explicit instruction.
- **Analytics**: `AnalyticsService::record()` (Analytics Foundation phase) and its fixed `AnalyticsEvent::EVENT_NAMES` vocabulary already exist — reused by adding two new event constants, not a new tracking mechanism.
- **Problem/Can You Solve This/Weekly Challenge/Problem Pulse/Solution**: every data source this feature needs (`ProblemValidationService::summary()`, `ProblemBuilderService::listPublic()`, `SolutionService::publishedCountForProblem()`, `ProblemChallengeService::findPublicCurrent()`, `WeeklyChallengeService::findCurrentPublic()`, `ProblemPulseService::getPulse()`) already exists and is already what each entity's own public page/API uses — reused directly, nothing duplicated.

## 2. Card Architecture Decision

**No new database table.** A "card" is a rendered PNG file, not a row — there is nothing to persist beyond the file itself (which lives on the existing `public` disk as a cache artifact, not a business record). `SocialCardService` is the single new service, one `*CardPath()` method per card type, each pulling its data from the exact same Services the entity's own real public page/endpoint already calls.

Five card types, as approved: `PROBLEM`, `CAN_YOU_SOLVE_THIS`, `WEEKLY_CHALLENGE`, `PROBLEM_PULSE`, `SOLUTION` — fixed constants on `SocialCardService::TYPES`, not an open/freeform type string.

## 3. Generation Strategy

**Pure PHP GD** (`imagecreatetruecolor`/`imagettftext`/`imagefilledrectangle`/`imagepng`), no new Composer package, no external image service, no Node-side rendering. Two bundled static TTF files (`resources/fonts/PlusJakartaSans-{Regular,Bold}.ttf`, ~29KB each, Latin-subset) — the same brand typeface already used site-wide (`frontend/app/assets/css/main.css`'s `font-family`), fetched once and committed as a real source asset (not a generated/cache file).

**Card text is rendered in English only**, deliberately — not a bilingual limitation this project is otherwise inconsistent about, but a real technical constraint: GD's `imagettftext()` has no complex-script shaping engine, and Bengali conjunct rendering requires one (a plain glyph-by-glyph renderer, which is all GD is, renders Bengali conjuncts incorrectly/illegibly). The page's actual `og:title`/`og:description` **meta text** (rendered by the browser/social platform's own font engine, not GD) remains fully bilingual via the existing i18n system — only the baked-in card *image* text is English. This is a deliberate, documented scope boundary, not an oversight.

## 4. Card Design System

1200×630px, matching the task's own recommended dimensions (the universal Open Graph/Twitter Card size). Shared visual language across all five types, built from one set of drawing primitives on `SocialCardService` (`drawHeader()`, `drawHeadline()`, `drawBody()`, `drawMetrics()`, `drawFooterDomain()`):

- **Wordmark**: "JOGAAR BANGLADESH," top-left, bold, brand secondary color.
- **Eyebrow pill**: the card type label (e.g. "CAN YOU SOLVE THIS?"), a light primary-tint rectangle.
- **Headline**: the resolved title, bold, word-wrapped up to 3 lines with an ellipsis if longer.
- **Supporting line(s)**: a short description and/or location/week-range, muted gray, up to 2 lines.
- **Metrics**: 1–2 lines of real counts only, bold, anchored near the bottom — never more than two, per the task's own "do not overload the card with data" instruction.
- **Footer**: "jogaar.bd" bottom-right, plus a thin brand-primary accent bar along the very bottom edge.

Colors are the same two brand tokens already defined in `frontend/app/assets/css/main.css`'s `@theme` (`--color-primary: #5ac4d4`, `--color-secondary: #134e6c`), duplicated as plain RGB constants on `SocialCardService` since GD has no CSS-variable concept — kept in sync by convention, not a build-time token pipeline (none exists in this project for backend assets).

## 5. Card Content Rules

| Card | Shows | Never shows |
|---|---|---|
| Problem | title, description (truncated), location, `have_problem` count, builder count | submitter identity, `raw_submission`, status, moderation fields |
| Can You Solve This | resolved title/intro (admin override or Problem fallback — see `docs/CAN_YOU_SOLVE_THIS_DESIGN.md`), location, `have_problem` count, builder count | admin notes, challenge internal id as a visible field |
| Weekly Challenge | title, week range, `have_problem` count, builder count | admin notes, `created_by` |
| Problem Pulse | period label, new-problems count, a combined validations/builders/solutions line | per-user activity, any individual's name |
| Solution | title, description (truncated), related Problem title | solution owner's name/email, feedback content, signal identities |

Every card-generating method checks `status === published` (Problem/Solution) or the entity's own already-established "currently public" rule (`ProblemChallengeService::findPublicCurrent()`'s live Problem-publish re-check; `WeeklyChallengeService::findCurrentPublic()`'s active+in-range check) before rendering anything — `null` (→ `404`) otherwise. No private field is ever read into a card in the first place, so there's structurally nothing to leak.

## 6. Open Graph / Twitter Card Strategy

Reuses the existing `useSeoMeta`/`useHead` pattern on each of the five pages — no duplicated SEO logic, no new meta-tag mechanism. Added: `ogImage`, `ogType` (`article` for Problem/Solution, `website` for the three snapshot-style pages), `ogUrl`, `twitterCard` (`summary_large_image` when an image exists, `summary` on Can You Solve This/Weekly Challenge's empty state, where `ogImage` is intentionally omitted rather than pointing at a card that would `404`), `twitterTitle/Description/Image`. `ogImage`/`twitterImage` point directly at the backend's own `GET /api/v1/social-cards/*` route — a fully-qualified absolute URL (required for OG), no separate "preview route" (`/share/problem/{slug}`) was built, per the task's own "do not create unnecessary public routes if the existing architecture can provide OG images directly" instruction. The card itself *is* the preview — visiting the image URL directly, or the share button's own inline context, covers Step 9 without a dedicated page.

## 7. Storage / Cache Behavior

Generated PNGs are cached on the existing `public` disk at `storage/app/public/social-cards/{key}.png` (served through the controller, not the disk's raw public URL, so the same code path handles both `Cache-Control`/`Content-Disposition` headers and the download variant). **Deterministic cache key**: `{type}-{id}-{content_fingerprint}-{hour_bucket}`.

- `content_fingerprint` — a short hash of exactly the text fields the card renders (title, description, intro, location, week range, as applicable). Changes immediately and correctly the moment an admin edits a title/description — including two edits inside the same database-timestamp second (the `updated_at` column here is whole-second precision only, which isn't fine-grained enough on its own; verified by `SocialCardTest::test_editing_the_problem_title_changes_the_cached_card()`, which caught this exact gap during development).
- `hour_bucket` (`now()->format('YmdH')`) — bounds the staleness of the live *count* metrics (validations/builders/solutions, which aren't part of the fingerprint) to at most one hour, without regenerating on every single request. Social platforms (Facebook/Twitter/LinkedIn) already cache `og:image` fetches themselves, often for a long time — exact to-the-second count freshness was never the goal of a shareable snapshot image.

No background job, no queue — generation is synchronous and cheap enough not to need one (see §3). No permanent duplicate file is ever created per share click — `?download=1` only changes the response's `Content-Disposition` header on the same cached file, never triggers a second render.

## 8. Share Buttons

`components/ui/ShareButtons.vue` — Facebook, LinkedIn, X, WhatsApp (plain platform share-intent URLs, opened in a popup window), Copy Link (Clipboard API), and the native Web Share API where `navigator.share` exists (covers Messenger and any other OS-level share target on mobile). **No dedicated Messenger button** — Facebook's Messenger share dialog requires a registered Facebook App ID, which this project doesn't have; building one would either silently fail or require new third-party app registration, neither of which fits "do not introduce ... unless absolutely necessary." No social login anywhere — every action here is a plain URL open or a clipboard write.

A "Download Image" button appears wherever `imageUrl` or `card` is passed (all five card locations).

**Download Image studio (2026-10-25, user request).** When the parent passes a `card` object (`{brand, eyebrow, title, subtitle, chips[], stats[{value,label}] (≤4), cta, linkLabel (site base URL only, e.g. `jogaar.bd`)}` — all five locations now do), "Download Image" opens `components/ui/ShareCardStudio.vue` instead of the backend PNG: a live 1080×1080 preview plus a theme picker (Jogaar, Cream, Navy, Peach, Sky, Night), an optional photo and an optional name; every change redraws immediately, and Download/Share export exactly the preview. Drawing is client-side Canvas 2D in `utils/shareCard.js` — which is also what makes Bangla render correctly (GD can't shape Bangla). Noto Sans Bengali comes from the site-wide Google Fonts stylesheet (`nuxt.config.js`; the whole site uses it for Bangla since 2026-10-25), and the studio waits for it via `loadShareCardFonts()`. The photo is read from a local file and never uploaded; theme + name are remembered per device in `localStorage` (`jb.share-card-prefs`), the photo is not. "Share image" (Web Share with files) appears where the browser supports it. A download still records `card_downloaded`. The backend PNG remains the `og:image`/Twitter image and the fallback when no `card` is passed.

## 9. Analytics

Two new events on the existing `analytics_events` table: `social_share_clicked` (`metadata: {card_type, platform}`) and `social_card_downloaded` (`metadata: {card_type}`). Recorded via a new, narrowly-scoped `POST /api/v1/social-cards/track` endpoint — the only client-side-only events this project tracks (every other event fires from inside an existing Service, triggered by a real backend action that already exists for a different reason). The endpoint validates `event`/`card_type`/`platform` against fixed whitelists (`Rule::in`) — never a generic "track anything" endpoint. No raw IP/user-agent is ever recorded, matching this project's analytics architecture from the Analytics Foundation phase, which has never collected either.

## 10. Tests

`tests/Feature/SocialCard/SocialCardTest.php` (20 tests): published-only gating for Problem/Solution cards, the three "no active challenge" empty-state 404s, correct `image/png` response, `Content-Disposition` (inline vs. `?download=1`), cache reuse across two requests (no duplicate file written), cache invalidation on a real content edit, and the two analytics events (including guest/nullable-user, and rejection of an invalid `card_type`/`platform`/`event`).

## 11. Deployment Requirements

- `resources/fonts/PlusJakartaSans-{Regular,Bold}.ttf` must ship with the deployed codebase (plain files, committed to the repo — not fetched at runtime, not a Composer/npm dependency).
- `storage/app/public` must remain writable by the web server (already a requirement for the existing `problem-evidence`/`avatars` uploads — no new requirement introduced).
- No `php artisan storage:link` dependency — cards are served through the application route/controller, never the disk's raw public URL, so the symlink isn't required for this feature specifically (though it may already be needed for the pre-existing evidence/avatar uploads).
- No new environment variables, no new queue worker, no new PHP extension (`gd`/`imagick` already present).

## 12. Explicitly NOT Implemented

Per the task's own strict scope: social login, social comments, a free-form, Canva-style card editor (the 2026-10-25 studio in §8 is deliberately limited to theme/photo/name — no layout, text or element editing), a follower system, viral/share-count ranking, a referral system, a reward system, a leaderboard, a new analytics architecture (the existing one was extended by exactly two event names), a new CMS, and a Messenger share button requiring a Facebook App ID this project doesn't have.
