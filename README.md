# SaaS Analytics API

Laravel backend for my [SaaS analytics dashboard](https://saas.abemt.dev) — the production counterpart to the React frontend. Token-authenticated REST API serving KPI aggregates, chart time-series, and a searchable activity feed.

## Design decisions

- **Pre-aggregated `daily_stats` table** — the charts and KPI cards never scan the raw `events` table. Aggregates are written per-day; reads are cheap regardless of event volume.
- **Period-over-period change** is computed against an equal-length previous window with careful day boundaries (a boundary bug here is exactly the kind of thing the test suite exists to catch — see `StatsTest`).
- **Server-side pagination, sorting and search** on the activity feed, with validated sort columns (you can't sort by arbitrary input).
- **Sanctum tokens** for auth; every stats endpoint is auth-gated.
- Indexes on `events.occurred_at` and `(type, occurred_at)` — the two paths the feed queries.

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/auth/login` | Token issue (demo: `demo@abemt.dev` / `password`) |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/stats/overview?range=7\|30\|90` | KPI cards with % change vs previous period |
| GET | `/api/stats/activity?range=7\|30\|90` | Daily logins/signups series |
| GET | `/api/projects/stats` | Tasks per active project |
| GET | `/api/activities?search=&sort=&dir=&per_page=` | Paginated activity feed |

## Run it

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed --force
curl -X POST localhost:8000/api/auth/login -H "Content-Type: application/json" \
  -d '{"email":"demo@abemt.dev","password":"password"}'
```

Seeder generates 90 days of stats with growth trend + weekday seasonality and ~350 events, so charts look alive out of the box.

## Tests

```bash
docker compose exec app php artisan test
```

13 feature tests: auth flow, auth-gating on every endpoint, range windowing math, series ordering, pagination, search filtering, sort-column validation.

## Stack

Laravel 13 · PHP 8.4 · MySQL 8.4 · Sanctum · Docker Compose (app + db, one command up)
