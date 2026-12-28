# Database Architecture — NxtPerson Private Limited

## 1. Engine & SQLite Constraints
- **Database:** SQLite (`pdo_sqlite`, `sqlite3`) configured in `config/database.php` with `foreign_key_constraints=true`, `busy_timeout=5000`, `WAL` journal mode, `synchronous=FULL`, `transaction_mode=DEFERRED`.
- **Concurrency:** Single-writer model; serialized write helper at `app/Support/SqliteSerializedWrite.php` (uses `ReflectionProperty` on `Connection::$transactions` with 3× retry).
- **Financial & Measurement Rules:**
  - Monetary values stored in **integer paise** (no floating-point currency).
  - Canonical produce weights use **accepted-only kg**.
  - Append-only audit logs and deletion restrictions on financial/referential tables (note: `distributor_verification_logs` currently lacks SQLite BEFORE UPDATE/DELETE triggers & FK indexes — flagged for K6/K8).

## 2. Core Domain Entity Groups

```mermaid
erDiagram
    USERS ||--o{ PRODUCE_LOTS : lists
    USERS ||--o{ DISTRIBUTOR_VERIFICATION_LOGS : reviews
    DISTRIBUTORS ||--o{ DISTRIBUTOR_VERIFICATION_LOGS : tracks
    DISTRIBUTORS }o--o{ PRODUCTS : distributes
    PRODUCT_CATEGORIES ||--o{ PRODUCTS : categorizes
    MANUFACTURERS ||--o{ PRODUCTS : makes
    BUYER_ORGANIZATIONS ||--o{ PURCHASE_ORDERS : places
    SUPPLIER_ORGANIZATIONS ||--o{ PURCHASE_ORDERS : fulfills
    PURCHASE_ORDERS ||--o{ INVOICES : bills
    INVOICES ||--o{ COMMERCIAL_PAYMENTS : settles
```

## 3. Migration Inventory & Pending Rollout
- **45** committed migrations live under `database/migrations/` (44 baseline + `2026_12_23_000001_add_verification_fields_to_distributors.php`).
- **Pending migration (NOT yet applied on live dev DB or review snapshots):**
  - `2026_12_23_000001_add_verification_fields_to_distributors.php` — adds `verification_status`, `source_type`, `contract_reference`, `contract_valid_from`, `contract_valid_until`, `contact_public`, `suspended_at`, `city`, `state`, and `distributor_verification_logs` audit table.
- Application code checks `Schema::hasColumn('distributors', 'verification_status')` before querying new columns so the app degrades safely prior to migration rollout.

## 4. Database Environments (Never Confuse These)
| Environment | Path | Tracked in Git? | Distributor Rows | Notes |
| --- | --- | :---: | ---: | --- |
| Fresh Checkout | Created via `setup-development.ps1 -InitFreshDatabase` | NO | `0` | Empty schema from migrations |
| Original Dev DB | `database/database.sqlite` | NO | `12` | Historical SHA-256 `289E0011...11925E`; migration `2026_12_23_000001` unapplied |
| Public Review Snapshot | `%TEMP%\nxtperson_local_review\review_snapshot.sqlite` | NO | `0` | Unpopulated snapshot; migration unapplied |
| Admin Review Snapshot | `%TEMP%\nxtperson_local_admin\admin_review.sqlite` | NO | `0` | Unpopulated snapshot; migration unapplied |
| Automated Tests | `:memory:` (`phpunit.xml`) | N/A | Fixture-driven | Isolated per test run via `RefreshDatabase` |

## 5. Safety Rules
- Never run `migrate:fresh`, `db:wipe`, or seeders against an existing/live database.
- Restoring **source code** from GitHub does **NOT** restore private business data.
- Rehearse any migration on a disposable copy first; preserve rollback safety.
