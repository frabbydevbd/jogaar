# Jogaar Bangladesh — Deployment

## 1. Environments

`local` → `staging` → `production`. Each of the three apps (backend, frontend, admin) is deployed independently but versioned together per release.

## 2. Services per Environment

| Service | Purpose |
|---|---|
| Laravel API (PHP-FPM + Nginx) | `/api/v1/*` |
| Nuxt server (Node) | SSR public frontend |
| Vue admin (static build) | served as static assets via Nginx/CDN |
| MySQL | primary datastore |
| Redis | cache + queue backend + session (for admin SPA if needed) |
| Queue worker(s) | `php artisan queue:work` — processes AI jobs, notifications |
| Queue worker(s) | `php artisan queue:work` — processes queued jobs (none today — notifications are synchronous) |
| Scheduler | `php artisan schedule:run` (cron) — analytics rollups, cleanup |

## 3. Domain Topology (required for cookie-based auth)

Sanctum SPA cookie auth (PROJECT_ARCHITECTURE.md §5) requires all three apps under one registrable domain:

| App | Domain |
|---|---|
| Public frontend | `jogaar.com` |
| Admin panel | `admin.jogaar.com` |
| API | `api.jogaar.com` |

This is not optional/cosmetic — the session cookie is scoped to `.jogaar.com`, and CORS `allowed_origins` must list these exact origins with `supports_credentials=true`.

## 4. Suggested Server Topology

- **Staging/small production**: single VM (or small managed containers) running PHP-FPM, Nginx, Node (Nuxt), MySQL, Redis, one queue worker process (supervisor-managed).
- **Growth-stage production**: split MySQL and Redis onto managed services; run 2+ app instances behind a load balancer; separate queue worker pool sized by AI job volume; Nuxt served via its own Node process(es) or platform (e.g. a Node host) fronted by a CDN for static assets.

Do not over-provision for scale that doesn't exist yet — start on the smallest topology that meets the "single VM" description above and split services out only when a real bottleneck appears.

## 5. Environment Variables

Each app ships `.env.example`; `.env` is never committed.

### Backend (`backend/.env.example`)
```
APP_NAME="Jogaar Bangladesh"
APP_ENV=local
APP_KEY=
APP_URL=http://localhost:8000
APP_LOCALE=bn
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jogaar_db
DB_USERNAME=
DB_PASSWORD=

CACHE_STORE=file          # local dev only — file/sync need no extra service.
QUEUE_CONNECTION=sync     # Switch both to "redis" once Redis is installed;
REDIS_HOST=127.0.0.1      # staging/production always use redis (see §4).
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=

# Sanctum SPA cookie auth — see PROJECT_ARCHITECTURE.md §5
FRONTEND_URL=http://localhost:3000
ADMIN_URL=http://localhost:5173
SESSION_DRIVER=file                   # local dev only; production: redis
SESSION_DOMAIN=localhost              # production: .jogaar.com
SESSION_SECURE_COOKIE=false           # production: true
SESSION_SAME_SITE=lax
SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:5173   # production: jogaar.com,admin.jogaar.com

AI_DEFAULT_DRIVER=openai
OPENAI_API_KEY=
GEMINI_API_KEY=
ANTHROPIC_API_KEY=
```

### Frontend (`frontend/.env.example`)
```
NUXT_PUBLIC_API_BASE=http://localhost:8000/api/v1
NUXT_PUBLIC_SITE_URL=http://localhost:3000
NUXT_PUBLIC_DEFAULT_LOCALE=bn
NUXT_PUBLIC_ANALYTICS_ID=
```

No auth token variables here by design — the frontend never holds a token; the browser's cookie jar is the only place auth state lives (PROJECT_ARCHITECTURE.md §5).

### Admin (`admin/.env.example`)
```
VITE_API_BASE=http://localhost:8000/api/v1
```

AI provider keys live only in the backend `.env` / encrypted `ai_providers` table — never in frontend or admin env files, consistent with AI_ARCHITECTURE.md §3.

## 6. CI/CD Outline

1. On PR: run backend test suite (`php artisan test`), lint (Pint), frontend/admin build check.
2. On merge to `main`: build artifacts (backend via Composer install --no-dev; frontend `nuxt build`; admin `vite build`), run migrations (`php artisan migrate --force`) on deploy, restart queue workers, warm caches (`config:cache`, `route:cache`).
3. Staging deploys automatically on merge; production deploys manually/gated (tag or approval step), given the destructive-migration risk.

## 7. Backups

- MySQL: automated daily full backup + binlog for point-in-time recovery, retained per a defined window (e.g. 14 daily + 4 weekly).
- Uploaded files (evidence attachments, avatars): backed up alongside or stored on object storage with its own versioning/lifecycle policy from the start, to avoid a later migration.

## 8. Monitoring & Logging

- Application errors: centralized log aggregation (Laravel log channel → file + external sink); no stack traces ever returned to clients (API_DOCUMENTATION.md §1).
- Queue health: failed job count and AI job failure rate surfaced in the admin AI Jobs screen (ADMIN_MODULES.md §1) as the primary operational signal, since AI processing is the most failure-prone async path.
- Uptime/health check endpoint (`/api/v1/health`) for external monitoring.

## 9. Security Hardening Checklist

- HTTPS enforced everywhere (staging + production); `SESSION_SECURE_COOKIE=true` in both.
- Session cookie `HttpOnly` + `SameSite=Lax`; CSRF cookie (`XSRF-TOKEN`) readable by JS by design, never used as a bearer credential on its own.
- No auth token is ever stored in `localStorage`/`sessionStorage` — auth is cookie-only (PROJECT_ARCHITECTURE.md §5.7).
- Sanctum stateful domains restricted to the exact known frontend/admin origins; CORS `allowed_origins` is an explicit list, never `*`, with `supports_credentials=true`.
- Rate limiting on auth and submission endpoints (API_DOCUMENTATION.md §11).
- File upload validation: MIME/type/size checks, stored outside the public webroot with signed/controlled access.
- AI API keys encrypted at rest, admin-only visibility, never returned by any API response.
- Admin panel access restricted (role check + optionally IP allowlist for `super_admin` actions) and all destructive admin actions written to `admin_audit_logs`.
- Regular dependency updates (Composer/npm) tracked, not ad hoc.
