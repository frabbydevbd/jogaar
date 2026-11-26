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
- **Growth-stage production**: split MySQL and Redis onto managed services; run 2+ app instances behind a load balancer; separate queue worker pool if queued jobs are introduced; Nuxt served via its own Node process(es) or platform (e.g. a Node host) fronted by a CDN for static assets.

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

MAIL_MAILER=smtp          # "log" in local dev — writes mail to storage/logs/laravel.log
MAIL_SCHEME=null          # "smtps" for port 465; 587 uses STARTTLS automatically
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_TIMEOUT=10           # seconds; otherwise PHP's 60s socket default
MAIL_FROM_ADDRESS=noreply@jogaar.com
MAIL_FROM_NAME="${APP_NAME}"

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

**Mail.** The only email the app sends today is the password-reset link (status-change notifications are database-only, see `NOTIFICATIONS_DESIGN.md`). Any SMTP provider works with the block above — no provider-specific package. `MAIL_FROM_ADDRESS` must be an address/domain the provider is allowed to send as (for Gmail SMTP: the account's own address, authenticated with a Google App Password; for a transactional provider: a verified domain with SPF/DKIM set up, or mail lands in spam). After changing these, check delivery with:

```
php artisan config:clear   # or config:cache in production
php artisan mail:test you@example.com
```

It prints the transport error on failure — useful because `/auth/forgot-password` deliberately hides every failure (it only logs it).

### Frontend (`frontend/.env.example`)
```
NUXT_PUBLIC_API_BASE=http://localhost:8000/api/v1
NUXT_PUBLIC_SITE_URL=http://localhost:3000
NUXT_PUBLIC_DEFAULT_LOCALE=bn
NUXT_ROBOTS_DISALLOW_ALL=false   # true on staging — robots.txt then disallows everything
```

`NUXT_PUBLIC_SITE_URL` must be the real public origin in production — `sitemap.xml` and `robots.txt` build their absolute URLs from it, and so do canonical URLs, `og:url` and the homepage JSON-LD, the `hreflang` alternates for both languages (`/` and `/en/`), and the breadcrumb/FAQ structured data.

**GA4 / GTM / Meta Pixel IDs and search-engine verification tokens are not env vars.** Set them in the admin panel under **Site Settings** after deploying; they go live on the next page load. Leave them empty on staging so staging traffic doesn't pollute production analytics. The old `NUXT_PUBLIC_ANALYTICS_ID` was never read by anything and has been removed. See `SEO_AND_TRACKING_DESIGN.md`.

No auth token variables here by design — the frontend never holds a token; the browser's cookie jar is the only place auth state lives (PROJECT_ARCHITECTURE.md §5).

### Admin (`admin/.env.example`)
```
VITE_API_BASE=http://localhost:8000/api/v1
```

### Sign in with Google

Optional, configured in the admin panel, with no env vars:

1. Google Cloud Console → APIs & Services → Credentials → **Create OAuth client ID**, type **Web application**. Configure the OAuth consent screen first if asked; only the basic `email`/`profile` scopes are used.
2. Under **Authorized JavaScript origins**, add every origin the public site runs on: the production URL, staging, and `http://localhost:3000` for local work. No redirect URIs or client secret are needed. The site uses the Google Identity Services button, and the backend only verifies the ID token it returns.
3. Paste the client ID into admin → **Site Settings → Sign in with Google**. The button appears on `/login` and `/register` on the next page load; clearing the field hides it.

The backend calls `https://oauth2.googleapis.com/tokeninfo` on each Google sign-in, so the API server needs outbound HTTPS to Google.

## 6. CI/CD Outline

1. On PR: run backend test suite (`php artisan test`), lint (Pint), frontend/admin build check.
2. On merge to `main`: build artifacts (backend via Composer install --no-dev; frontend `nuxt build`; admin `vite build`), run migrations (`php artisan migrate --force`) on deploy, restart queue workers, warm caches (`config:cache`, `route:cache`).
3. Staging deploys automatically on merge; production deploys manually/gated (tag or approval step), given the destructive-migration risk.

### 6a. Compression

- Built JS/CSS are pre-compressed at build time (`nitro.compressPublicAssets` in `frontend/nuxt.config.js`) and served compressed by the Nitro server itself.
- **HTML pages and the `/_i18n/*/messages.json` language file are not** — enable gzip/brotli for `text/html` and `application/json` on the reverse proxy (nginx `gzip on; gzip_types text/html application/json;`). Measured on a simulated 3G phone (1.6 Mbps, 4× CPU): pages went from ~1 MB to ~0.5 MB and first paint from ~2.2 s to ~0.8 s with asset compression plus the SSR→hydration API hand-off in `frontend/app/composables/useApi.js`; proxy compression of the ~100 KB HTML saves another ~80 KB per page.

## 7. Backups

- MySQL: automated daily full backup + binlog for point-in-time recovery, retained per a defined window (e.g. 14 daily + 4 weekly).
- Uploaded files (evidence attachments, avatars): backed up alongside or stored on object storage with its own versioning/lifecycle policy from the start, to avoid a later migration.

### 6b. First run on a new server

- `php artisan migrate --force`, then `php artisan db:seed --force` — the seeders are safe to re-run (they only add what's missing and never overwrite an admin's edits). The well-known `test@example.com` login is seeded **only** in `local`/`testing`.
- Create the first admin: register normally on the site, then `php artisan user:make-admin you@example.com` (`--super` for super_admin, `--revoke` to undo).
- Replace the `[contact e-mail]` placeholder in the Terms and Privacy pages (admin → Pages) and have them reviewed — they are drafts.

### 6c. Optional features switched on by `.env`

| Feature | Variables | Off when |
|---|---|---|
| Phone + OTP sign-in | `SMS_DRIVER=bulksmsbd`, `SMS_SENDER_ID`, `SMS_BULKSMSBD_API_KEY` (`SMS_BULKSMSBD_URL` optional) | any of them is missing — users see nothing about phone sign-in. `SMS_DRIVER=log` writes codes to the log for local testing and never counts as "on" in production. Another provider = one class implementing `App\Services\Sms\SmsSender`, registered in `SmsManager` |
| Error e-mails | `ERROR_ALERT_EMAIL` (comma-separated) | empty |
| Admin review alerts | `ADMIN_URL` (for the link) | — always sent to active admins; without `ADMIN_URL` the e-mail has no button |

## 8. Monitoring & Logging

- **Error e-mails (free):** set `ERROR_ALERT_EMAIL` and every unhandled server error is e-mailed (`App\Services\ErrorAlertService`): message, file:line, URL, user id and the first trace frames — never request bodies. The same error is sent at most once per 15 minutes and at most 20 alerts go out per hour; throttling uses the file cache so a database outage still gets reported. 404s and validation errors are never reported, so never alerted.

- Application errors: centralized log aggregation (Laravel log channel → file + external sink); no stack traces ever returned to clients (API_DOCUMENTATION.md §1).
- Queue health: failed job count, once any queued job exists.
- Uptime/health check endpoint (`/api/v1/health`) for external monitoring.

## 9. Security Hardening Checklist

- HTTPS enforced everywhere (staging + production); `SESSION_SECURE_COOKIE=true` in both.
- Session cookie `HttpOnly` + `SameSite=Lax`; CSRF cookie (`XSRF-TOKEN`) readable by JS by design, never used as a bearer credential on its own.
- No auth token is ever stored in `localStorage`/`sessionStorage` — auth is cookie-only (PROJECT_ARCHITECTURE.md §5.7).
- Sanctum stateful domains restricted to the exact known frontend/admin origins; CORS `allowed_origins` is an explicit list, never `*`, with `supports_credentials=true`.
- Rate limiting on auth and submission endpoints (API_DOCUMENTATION.md §11).
- File upload validation: MIME/type/size checks, stored outside the public webroot with signed/controlled access.
- Admin panel access restricted (role check + optionally IP allowlist for `super_admin` actions) and all destructive admin actions written to `admin_audit_logs`.
- Regular dependency updates (Composer/npm) tracked, not ad hoc.
