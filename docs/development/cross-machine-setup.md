# Cross-Machine Development Setup

## 1. Prerequisites
- **PHP 8.3+** with extensions: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `zip`
- **Composer 2.x**
- **Node.js 20+** and **npm**
- **Git**

## 2. Windows Setup (PowerShell 5.1+ — Path-with-Spaces Safe)

```powershell
git clone https://github.com/dilk-8838/nxtperson.git
cd nxtperson
git checkout handover/k5-portable-development

# Non-mutating environment check
.\scripts\verify-environment.ps1

# Safe setup: locked installs, .env copy (if missing), key:generate, fresh disposable DB & Vite build
.\scripts\setup-development.ps1 -InitFreshDatabase

# Run Vite check & focused regression suite
.\scripts\verify-project.ps1

# Run full isolated PHPUnit suite (512M memory)
.\scripts\verify-project.ps1 -FullSuite
```

## 3. Linux / macOS Setup

```bash
git clone https://github.com/dilk-8838/nxtperson.git
cd nxtperson
git checkout handover/k5-portable-development
composer install --no-interaction --prefer-dist
npm ci
cp -n .env.example .env
php artisan key:generate --no-interaction
touch database/database.sqlite
php artisan migrate --no-interaction
npm run build
php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result
```

## 4. Database Distinctions (Critical)
| Database | Location | In Git? | Contents |
| --- | --- | :---: | --- |
| Fresh checkout DB | Created by `-InitFreshDatabase` | NO | **Empty schema** from committed migrations |
| Original dev DB | `database/database.sqlite` | NO | Existing dev records (incl. `12` distributor rows; `2026_12_23_000001` unapplied) |
| Public review snapshot | `%TEMP%\nxtperson_local_review\review_snapshot.sqlite` | NO | Snapshot with **`0` distributor rows** |
| Admin review snapshot | `%TEMP%\nxtperson_local_admin\admin_review.sqlite` | NO | Snapshot with **`0` distributor rows** |
| Automated test DB | `:memory:` (`phpunit.xml`) | N/A | Created/destroyed per test run via `RefreshDatabase` |

## 5. Starting the Local Dev Server
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```
For hot-reload frontend development, run `npm run dev` in a second terminal. Remove `public/hot` before running production asset verification.

## 6. Troubleshooting
- **PHPUnit memory exhaustion:** Always pass `-d memory_limit=512M`.
- **Vite manifest not found:** Run `npm run build`.
- **SQLite locked errors:** Ensure no lingering `php artisan serve` or background PHP process holds the file.
- **No distributors shown:** A fresh database has `0` rows by design. Populate synthetic test records only in disposable databases, never in production without owner onboarding approval.
