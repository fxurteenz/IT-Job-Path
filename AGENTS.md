# AGENTS.md — IT-Job-Path

Guidelines for AI coding agents and developers working in this repository.

## 1. Project & Tech Stack

- **Domain:** Single-university job board + Job Role Skill Demand Analytics (unified 1–5 skill level scale, multi-discipline, not limited to IT).
- **Architecture:** **API-First** on a Laravel 13 monolith.
  - **Backend:** Laravel 13, PHP 8.4 (supports `>= 8.3`), Laravel Sanctum (SPA cookie auth), MySQL 8.0.
  - **Frontend:** Blade (page shells + `<x-ui.*>` primitives), Alpine.js 3, Tailwind CSS v4, Vite.
- **Strict Exclusions:**
  - **Do NOT** install or use Livewire, Filament, Flux, or external UI component libraries.
  - **Do NOT** use Laravel `lang/` translation files — UI copy, validation messages, and enum labels are **Thai-only** inline.
  - **Do NOT** add SEO/SSR data-fetching logic to `routes/web.php` unless explicitly requested.

## 2. Development Environment (Docker)

Run all PHP, Composer, Artisan, Node, and Vite commands inside Docker containers:

```sh
# Backend commands
docker compose exec -T app php artisan test
docker compose exec -T app composer lint        # Laravel Pint (fix)
docker compose exec -T app composer lint:test   # Laravel Pint (check)

# Frontend commands
docker compose run --rm node npm run format       # Prettier (fix)
docker compose run --rm node npm run format:check # Prettier (check)
docker compose run --rm node npm run build        # Vite production build
```

## 3. Team Ownership Boundaries (FE / BE Split)

Respect directory ownership to avoid merge conflicts between the Backend and Frontend teams:

- **Backend owns:** `app/**`, `bootstrap/**`, `config/**`, `database/**`, `routes/api.php`, `tests/**`, `composer.json`, `pint.json`
- **Frontend owns:** `resources/views/**`, `resources/js/**`, `resources/css/**`, `routes/web.php`, `public/images/**`, `package.json`, `vite.config.js`, `.prettierrc`
- **Shared API Contract:** `docs/api/*.md` (agree on request/response shapes here before parallel implementation; FE copies success JSON into `resources/js/mocks/*.json`).

## 4. Backend Rules (`/api/v1/*`)

- **Request Lifecycle:** `Controller → FormRequest → Policy → Action → API Resource + ApiResponse`.
  - Keep controllers thin (no queries or business logic).
  - Put each use case in `app/Actions/<Domain>/<VerbNoun>.php`.
- **Unified API Envelope:** Always return responses via `App\Support\ApiResponse` and `JsonResource` (never return raw Eloquent models). Follow `snake_case` keys, ISO-8601 timestamps, and `{ "value": ..., "label": "..." }` for enums.
- **Enums:** Use backed enums in `app/Enums/` with `label()` and `toArray()` instead of magic strings/numbers.
- **Migrations:** Never edit a migration file that has already been committed/merged; create a new migration instead (required for FTP/SQL-import deployments).

## 5. Frontend Rules (Blade Shell + Alpine.js + Tailwind v4)

- **Web Routes:** `routes/web.php` must only use `Route::view()` with `guest`, `auth`, or `role:*` middleware.
- **Alpine.js:** Keep `x-data` minimal in Blade; put component logic in `resources/js/components/*.js` (`Alpine.data`) and shared state in `resources/js/stores/*.js`.
- **API Calls:** Never call `fetch()` directly in components. Always go through `resources/js/api/endpoints/*.js` → `resources/js/api/client.js` (handles Sanctum CSRF cookie, 419 retry, mock mode via `VITE_USE_MOCKS=true`, and `ApiError`).
- **UI States & Security:** Every API-driven view must handle `loading`, `empty`, `error`, and `ready` states. Use `x-text` (never `x-html` for user/API content).
- **Styling & Accessibility:** Use Tailwind v4 semantic tokens (`@theme` in `resources/css/app.css`, no raw hex colors), native `<dialog>` via `<x-ui.modal>`, and accessible form attributes (`<label for>`, `aria-invalid`, `role="alert"`).

## 6. Shared Hosting Constraints (FTP-Only / No SSH / No Cron)

- Keep `SESSION_DRIVER=database`, `CACHE_STORE=database`, and `QUEUE_CONNECTION=sync`. Do **not** introduce Redis, Supervisor workers, or cron-dependent background jobs.
- Skill demand analytics use monthly bucket tables (`job_role_monthly_stats`, `job_role_skill_monthly_stats`) updated incrementally via `defer()` when a posting's status changes, plus an Admin manual recalculate endpoint.

## 7. Reference Documentation

- Architecture, DB schema, & FTP deployment: `docs/ARCHITECTURE.md`
- Coding conventions: `docs/CONVENTIONS.md`
- API response contract & mock workflow: `docs/api/README.md`
- Git branching & PR workflow: `CONTRIBUTING.md`
