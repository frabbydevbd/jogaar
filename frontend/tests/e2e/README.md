# Frontend browser tests

Read-only smoke tests (Playwright) for the public site. They run against an
**already running** frontend and backend and never create data.

```bash
cd frontend
npx playwright install chromium        # once per machine
E2E_BASE_URL=http://localhost:3000 \
E2E_API_BASE=http://localhost:8002/api/v1 \
npm run test:e2e
```

Each test guards a bug that really happened (blank page after quick menu
navigation, duplicate API calls on load, one URL for both languages, …) —
see the comment above each one in `smoke.spec.js`. Runs once on a phone
viewport and once on desktop.
