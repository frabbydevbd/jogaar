# Jogaar Bangladesh

A Bangladesh-focused **Problem Intelligence, Validation, and Builder Discovery** platform. People submit real, everyday business problems; the community validates them (have it too / need it solved / would pay for it); builders commit publicly and ship solutions against demand that's already proven — not a guess.

## Tech Stack

| App | Stack |
|---|---|
| `backend/` | Laravel 13, MySQL, Sanctum (SPA cookie auth), Pint |
| `frontend/` | Nuxt 4, Vue 3, Tailwind v4 (CSS-first `@theme`), Pinia, `@nuxtjs/i18n` (bn/en), GSAP, SSR |
| `admin/` | Vue 3, Vite, plain English-only UI (no i18n, no redesign) |

All three are separate apps talking over one versioned REST API (`/api/v1`). The public frontend and the admin panel are two independent sessions against the same backend — see [Project Architecture §5](docs/PROJECT_ARCHITECTURE.md) for why, and the gotcha below.

## Repo Structure

```
backend/   Laravel API — Controller → Form Request → Service → Model → Resource
frontend/  Public site — SSR, bilingual, Pinia store per feature module
admin/     Admin panel — plain CRUD over the same API, English only
docs/      All project documentation (start here)
```

## Documentation

**Start here:**
- [Roadmap & Remaining Work](docs/ROADMAP.md) — what's built, what's next, and the working convention for proposing new phases
- [Project Architecture](docs/PROJECT_ARCHITECTURE.md) — conventions, auth model, module layout
- [Database Design](docs/DATABASE_DESIGN.md)
- [API Documentation](docs/API_DOCUMENTATION.md)

**Feature/domain design docs:**
- [Problem Domain](docs/PROBLEM_DOMAIN_DESIGN.md) · [Problem Discovery](docs/PROBLEM_DISCOVERY_DESIGN.md) · [Problem Validation](docs/PROBLEM_VALIDATION_DESIGN.md) · [Problem Opportunity](docs/PROBLEM_OPPORTUNITY_DESIGN.md) · [Problem Pulse](docs/PROBLEM_PULSE_DESIGN.md)
- [Can You Solve This?](docs/CAN_YOU_SOLVE_THIS_DESIGN.md) · [Weekly Challenge](docs/WEEKLY_CHALLENGE_DESIGN.md)
- [Solution Domain](docs/SOLUTION_DOMAIN_DESIGN.md) · [Solution Feedback & Adoption](docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md)
- [Builder Domain](docs/BUILDER_DOMAIN_DESIGN.md)
- [Comment Domain](docs/COMMENT_DOMAIN_DESIGN.md) · [Tag Domain](docs/TAG_DOMAIN_DESIGN.md)

**Frontend / admin / ops:**
- [Frontend Routes](docs/FRONTEND_ROUTES.md)
- [Admin Modules](docs/ADMIN_MODULES.md)
- [Localization](docs/LOCALIZATION.md)
- [Deployment](docs/DEPLOYMENT.md)
- [SEO & Tracking (GA4 / GTM / Meta Pixel)](docs/SEO_AND_TRACKING_DESIGN.md)

## Local Development

Each app has its own `.env.example` — copy it to `.env` before running.

```bash
cd backend && composer install && cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan storage:link   # required once — see gotcha below
php artisan serve          # http://localhost:8000

cd frontend && npm install && cp .env.example .env && npm run dev   # http://localhost:3000

cd admin && npm install && cp .env.example .env && npm run dev     # http://localhost:5173
```

### Gotchas that will cost you an afternoon if you skip them

- **`php artisan storage:link` is not optional.** Without it, every uploaded file (avatars, problem evidence screenshots) 404s even though the upload itself succeeds — the symlink from `public/storage` to `storage/app/public` has to exist.
- **`APP_URL` must match the port you actually run the backend on.** File URLs (`avatar_url`, evidence `file_url`, etc.) are built from `APP_URL`, not the live request — if you run `php artisan serve --port=8001` but `.env` still says `:8000`, every generated file link silently points at a dead port.
- **The admin panel and public frontend do *not* share a session**, despite both talking to `localhost`. `ScopeSessionCookieToOrigin` + a custom `VerifyCsrfToken` give each origin its own session/CSRF cookie name specifically so logging into one never affects the other (a deliberate 2026-10-03 reversal of an earlier "single identity" design — see Project Architecture §5.6). If you add a new frontend-facing app, add its origin to `FRONTEND_URL`/`ADMIN_URL`-style config in both `config/cors.php` and `config/sanctum.php`'s `SANCTUM_STATEFUL_DOMAINS` — host **and** port both have to match exactly, or every client-side (non-SSR) request past the first guest page view silently fails CORS/session auth while server-rendered pages keep working, which makes the symptom very confusing to diagnose. Outside production, any `localhost`/`127.0.0.1` port is now accepted automatically (`allowed_origins_patterns` in `config/cors.php`, `localhost:*` in `config/sanctum.php`), so a second `nuxt dev` that lands on 3001 no longer hits this — production still needs exact origins.

## Running Tests

```bash
cd backend && php artisan test     # ~800 tests, full feature coverage
cd backend && ./vendor/bin/pint    # code style check
```

The frontend has read-only Playwright smoke tests against a running site — `cd frontend && npm run test:e2e` (see `frontend/tests/e2e/README.md`); each guards a bug that actually happened. The admin panel still has no automated tests.

## Conventions (the short version)

- Backend: every endpoint is Controller → Form Request (validation) → Service (business logic) → Model → Resource (response shape). No logic in controllers, no raw SQL in controllers.
- Status fields are plain strings, never DB enums or booleans — allowed values enforced in code (model constants), not the schema.
- Child content is hard-deleted by default; nothing is soft-deleted unless a design doc says otherwise.
- No denormalized counters — counts are computed dynamically at read time.
- Frontend: one Pinia store per feature module (`modules/*/stores/*.js`), SSR-first for public content pages, explicit component imports (no global auto-import reliance).
- Full conventions, with the reasoning behind each one, are in [Project Architecture](docs/PROJECT_ARCHITECTURE.md).
