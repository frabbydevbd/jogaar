# Jogaar Bangladesh

Bangladesh-focused Problem Intelligence, Problem Validation, and Builder Discovery platform.

## Structure

- `backend/` — Laravel 13 REST API (MySQL, Redis, Queue, Sanctum SPA cookie auth)
- `frontend/` — Public site, Nuxt 4 / Vue 3, SSR, bilingual (bn/en)
- `admin/` — Admin panel, Vue 3 / Vite SPA
- `docs/` — Architecture documentation (start here)

## Documentation

- [Roadmap & Remaining Work](docs/ROADMAP.md) — **start here** for what's built and what's next
- [Project Architecture](docs/PROJECT_ARCHITECTURE.md)
- [Database Design](docs/DATABASE_DESIGN.md)
- [API Documentation](docs/API_DOCUMENTATION.md)
- [Frontend Routes](docs/FRONTEND_ROUTES.md)
- [Admin Modules](docs/ADMIN_MODULES.md)
- [AI Architecture](docs/AI_ARCHITECTURE.md)
- [Localization](docs/LOCALIZATION.md)
- [Deployment](docs/DEPLOYMENT.md)

## Local Development

Each app has its own `.env.example` — copy to `.env` before running. All three apps are configured to share a session cookie under `localhost` in development (see `docs/PROJECT_ARCHITECTURE.md` §5), so no additional local domain setup is required.

```
cd backend && composer install && php artisan migrate
cd frontend && npm install && npm run dev
cd admin && npm install && npm run dev
```
