# Security, Deployment & Migration Safety — NxtPerson

## 1. Security Architecture
- **Default-Closed Config:** `.env.example` sets `APP_DEMO_MODE=false`, `DEMO_ADMIN_ENABLED=false`, `GOOGLE_PLACES_ENABLED=false`, `AGRITECH_BACKUP_ENABLED=false`.
- **Proxy Handling:** Loopback-only `$middleware->trustProxies(at: ['127.0.0.1', '::1'])` in `bootstrap/app.php`. Configure explicit proxy IPs when deploying behind a reverse proxy.
- **Suspension Enforcement:** `Gate::before` denies all abilities for suspended users.
- **Privacy:** Distributor API & product detail views gate phone/WhatsApp on `contact_public`.
- **Secret Hygiene:** Zero secrets/keys/databases committed (`git log --all` secret scan = `0` matches).

## 2. Deployment Architecture & Readiness
- **Status:** **`NO-GO`** (deployment NOT authorized).
- **CI/CD Triggers:** None present in repository (no `.github/workflows/`, Dockerfile, or cloud deploy manifests).
- **Production Requirements (Before K13 GO):**
  - Real web server (Nginx/Apache/Caddy) serving `/build/assets/*` with `Cache-Control: immutable` (resolves `UI-002` Windows `php artisan serve` limitations).
  - `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_ENCRYPT=true`, `APP_DEMO_MODE=false`.
  - Remove route closures & move `env()` reads to `config/` to enable `config:cache` and `route:cache`.
  - Off-site backup provider selected and restore-tested (`OPS-001` / `OPS-003` / `AUD-006`).
  - CA sign-off on financial workflows (`DTD-014`) and approved legal policy PDF applied (`CR-011`).

## 3. Migration Safety & SQLite Operations
- **45** committed migrations (`database/migrations/`).
- `SqliteMigrationPreflightService` listens to 5 migration events in `AppServiceProvider`.
- Never run `migrate:fresh`, `db:wipe`, or seeders against live/existing databases.
- Rehearse pending migration `2026_12_23_000001_add_verification_fields_to_distributors.php` on a disposable copy of the target database before rolling out.
- See root runbooks (`PRODUCTION_BACKUP_AND_RESTORE_RUNBOOK.md`, `PRODUCTION_MIGRATION_RUNBOOK.md`) for historical operational procedures.

## 4. Technical Debt & Open Register Linkages
- Full roadmap & task mapping: [master-development-plan.md](../planning/master-development-plan.md).
- Technical debt register: [deadline-technical-debt-register.md](../nxtperson-agent-context/deadline-technical-debt-register.md).
- Consolidated audit register: [consolidated-audit-register.md](../nxtperson-agent-context/consolidated-audit-register.md).
