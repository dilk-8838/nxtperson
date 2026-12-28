# System Overview — NxtPerson Private Limited

## 1. Purpose & Business Verticals
NxtPerson Private Limited is a Laravel 13, server-rendered multi-vertical platform operating across three business verticals in the approved global order (`CF-005`):

1. **IT & Technology Service** — Enterprise consulting, web/e-commerce, custom ERP, cloud hosting, design, hardware integration, and IT hardware products.
2. **Agriculture & Agritech** — Farmer, Agripreneur/FPO, and Institutional Buyer portals; soil testing requests, weather/NDVI reference views, crop advisory, input catalogue, distributor locator, and B2B produce trade.
3. **Packaging & Paper Products** — Bagasse tableware, paper food packaging, aluminium foil containers/rolls, and commercial disposable products.

## 2. Architecture Diagram

```mermaid
flowchart TD
    Browser["Web Browser (Desktop / Tablet / Mobile)"]
    Routes["routes/web.php (incl. /api/* endpoints)"]
    MW["Middleware (auth, active, role, locale, throttle, trustProxies)"]
    Controllers["HTTP & API Controllers"]
    Policies["Authorization Policies"]
    Services["Domain Services & Unavailable Stubs"]
    Models["Eloquent Models"]
    DB["SQLite Database (WAL, FK, Triggers)"]
    Views["Blade Templates (layouts/app, dashboard, farmer-app)"]
    Assets["Vite v8 + Tailwind CSS v4 (public/build)"]

    Browser --> Routes --> MW --> Controllers
    Controllers --> Policies
    Controllers --> Services
    Services --> Models --> DB
    Controllers --> Views --> Assets
    Views --> Browser
```

## 3. Stack & Key Dependencies
- **PHP:** `^8.3` (verified `8.3.36`)
- **Framework:** `laravel/framework: ^13.17`
- **Database:** SQLite (`pdo_sqlite`, `sqlite3`, triggers & foreign keys)
- **Frontend:** Blade + Tailwind CSS `^4.0.0` + Vite `^8.0.0` + `laravel-vite-plugin: ^3.1`
- **Testing:** PHPUnit `^12.5.12` (isolated `DB_DATABASE=:memory:` via `phpunit.xml`)
- **Dev Tooling:** `laravel/pint`, `laravel/pail`, `laravel/tinker`, `nunomaduro/collision`, `fakerphp/faker`

## 4. Application Boundaries
- **Public Marketing & Discovery:** `layouts/app.blade.php` — Homepage, About, Contact, Media, Careers, Industry Service vertical pages, Products & Master Catalogue (web + pure-PHP PDF), Distributor Directory, Partner/Network, Policies (draft-gated).
- **Authenticated Stakeholder Dashboards:** `layouts/dashboard.blade.php` + `config/dashboards.php` — Admin, Buyer, Supplier, Distributor (reusing Supplier backend), FPO/Cooperative, Warehouse, Logistics, Finance.
- **Farmer Experience:** `layouts/farmer-app.blade.php` + shared `<x-navbar />` — Home, Shop, Cart, My Farm, Crop Advisory, Crops.
- **External Integrations (Inactive Stubs in Production):** Google Places (`GOOGLE_PLACES_ENABLED=false`), Weather, Mandi, Produce Grading, Produce Pricing, Crop Advisory AI providers fail safely via `Unavailable*Provider` classes.

## 5. Known Architectural Limitations
- **Production Readiness:** `NO-GO`.
- **SQLite Concurrency:** Single-writer model; mitigated in part by `SqliteSerializedWrite` (uses `ReflectionProperty` on `Connection::$transactions` with 3× retry, brittle across Laravel upgrades) and `SqliteMigrationPreflightService` (`REM-003A`); further hardening tracked under `REM-003B` / `OPS-001`.
- **Cache Blockers:** Route closures in `routes/web.php` block `route:cache`; direct `env()` calls in `AppServiceProvider::boot()` (`VITE_HOT_FILE`, `APP_FORCE_HTTPS`) break under `config:cache`.
- **No Separate `routes/api.php`:** `/api/parcels/{parcel}` and `/api/distributors/lookup` live inside `routes/web.php` under web middleware.
- **Global Authorization Hook:** `Gate::before` in `AppServiceProvider::boot()` denies all abilities when `$user->isSuspended()`.
- **Financial Approval & CA Sign-off:** `FIN-CF-001`–`005` / `DTD-014` remain pending CA/owner sign-off.
- **External Providers:** Live integrations (Google Places, Weather, Mandi, AI grading) are unconfigured/disabled stubs.
- **Approved Policies PDF:** `NxtPerson-Policies-and-Terms-Client-Review (1).pdf` is unavailable locally; all 15 policies remain `draft`.
