# Deployment and Rollback Runbook — NxtPerson Private Limited

> **Status:** Reference preparation only. **Production readiness is `NO-GO`. Deployment is NOT authorized.**

## 1. Prerequisites (Must Be Complete Before Any Deployment)
- Explicit Owner **GO** approval.
- CA sign-off on `FIN-CF-001`–`005` (`DTD-014`).
- Approved policy PDF implemented (`CR-011`).
- Off-site encrypted backup provider selected and restore-verified (`OPS-001` / `OPS-003`).
- Real web server (Nginx / Apache / Caddy) serving `/build/assets/*` with `Cache-Control: immutable`.
- PHP 8.3+ with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `zip`.
- SQLite journal mode confirmed (`WAL` vs `DELETE`).

## 2. Safe Environment Overrides (Never Commit Real `.env`)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_DEMO_MODE=false`
- `DEMO_ADMIN_ENABLED=false`
- `SESSION_ENCRYPT=true`
- `GOOGLE_PLACES_ENABLED=false` (unless explicitly approved)
- `AGRITECH_BACKUP_ENABLED=true` (only after off-site provider configured & tested)
- Explicit reverse-proxy IPs in `bootstrap/app.php` if behind a load balancer.

## 3. Release Sequence (Fresh Production Launch)
1. Take verified snapshot/backup of target environment (if non-empty) and verify SHA-256.
2. Deploy approved release commit from private repository (never force-push or deploy dirty tree).
3. Install locked dependencies:
   - `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`
   - `npm ci --ignore-scripts && npm run build`
4. Verify `public/build/manifest.json` exists and `public/hot` does NOT exist.
5. Prepare `.env` with unique `php artisan key:generate --force` (only on initial fresh setup).
6. Run `php artisan migrate --force` **only after** verifying `DB_DATABASE` points to the intended fresh/backed-up DB.
7. Remove route closures / direct `env()` reads (K6–K13 follow-up) before enabling `config:cache` & `route:cache`; run `php artisan view:cache`.
8. Start queue worker and cron scheduler (`orders:process-sla`, `inventory:reconcile`, `system:process-outbox-and-disputes`).
9. Run read-only health check (`/up`) and smoke tests on `/`, `/products-catalogue`, `/distributors`, `/login`.

## 4. Rollback Procedure
1. Put app in maintenance mode (`php artisan down`).
2. Restore previous release artifact/commit & rebuild `public/build`.
3. Only roll back database from the verified pre-deployment backup snapshot — never run destructive `migrate:fresh` or `down()` on tables containing live audit logs (`distributor_verification_logs` blocks destructive rollback by design).
4. Run `PRAGMA integrity_check` and `PRAGMA foreign_key_check` before bringing the app back up (`php artisan up`).
