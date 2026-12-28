# NxtPerson Agritech — SQLite Durability and Multi-Process Concurrency (`REM-003A` / `AUD-007`)

**Date:** 21 December 2026  
**Scope:** `TASK REM-003A` — SQLite Durability & Multi-Process Transaction Integrity (`AUD-007`, `P00-012`)  
**Release Posture:** **Production NO-GO** | **GitHub Upload:** **NOT AUTHORIZED**  
**Latest Verified Baseline:** `481` PHPUnit tests, `481` passed, `0` failed, `4,990` assertions (`php -d memory_limit=512M vendor/bin/phpunit --do-not-cache-result`, `246,873 ms`, exit code `0`); `44` migrations; `database/database.sqlite` SHA-256 unchanged (`289E0011E88992BDC3AB614327EBD49CE267E0B744F826AF4BF67EEE7511925E`).

---

## 1. Runtime SQLite Connection & PRAGMA Configuration

Configured in [config/database.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/config/database.php#L35-L45) and applied by Laravel's `SQLiteConnector` on every SQLite connection:

| Setting | Env Key | Default | Verified Runtime Value |
|---|---|---|---|
| `journal_mode` | `DB_SQLITE_JOURNAL_MODE` | `'WAL'` | `wal` |
| `synchronous` | `DB_SQLITE_SYNCHRONOUS` | `'FULL'` | `2` (`FULL`) |
| `busy_timeout` | `DB_BUSY_TIMEOUT` | `5000` | `5000` ms |
| `foreign_key_constraints` | `DB_FOREIGN_KEYS` | `true` | `1` (enabled) |
| `transaction_mode` | — | `'DEFERRED'` | `DEFERRED` default; serialized writes upgrade explicitly via `BEGIN IMMEDIATE` |

---

## 2. Raw `PDO` & Transaction Inventory

- **[SqliteSerializedWrite.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Support/SqliteSerializedWrite.php):** Primary write-serialization helper for SQLite.
  - At top level (`transactionLevel() === 0` and `! $pdo->inTransaction()`), acquires `BEGIN IMMEDIATE` with bounded retry (max 3 attempts, 15–40 ms jittered backoff) **exclusively** on initial lock acquisition (`SQLITE_BUSY` / `SQLITE_LOCKED`, error codes `5`/`6` or `'locked'`/`'busy'`). `$callback()` is never retried.
  - Synchronizes `Illuminate\Database\Connection::$transactions` to `1` on `BEGIN IMMEDIATE` and back to `0` on commit/rollback, and calls `DatabaseTransactionsManager::commit($connName, 1, 0)` on root commit.
  - Nested calls in **both** directions (`SqliteSerializedWrite` → `DB::transaction()`, `SqliteSerializedWrite` → `SqliteSerializedWrite`, and `DB::transaction()` → `SqliteSerializedWrite`) route through `$conn->transaction(\Closure::fromCallable($callback))`, using native Laravel savepoints (`SAVEPOINT transN`) and `afterCommit` / `afterRollBack` staging.
  - Never disables `PRAGMA foreign_keys`.
- **[SqliteBackupService.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Services/SqliteBackupService.php):** Raw `PDO` connections at `createBackup()` and `verifySqliteFile()` enforce `PRAGMA busy_timeout = 5000`.
  - `createBackup()` accounts for `-wal` file bytes in free-space checks, appends a 4-char random suffix to `$baseName`, records observed `PRAGMA journal_mode` in the manifest, and unlinks temporary/partial artifacts if encryption fails.
  - `restoreToTarget()` creates the pre-restore rollback snapshot using `VACUUM INTO` (with `copy` + `-wal` fallback if the target is corrupt/non-SQLite), disconnects Laravel's `sqlite` connection when targeting it, and passes `unlinkOnFailure: false` when verifying `$targetDbPath`.
- **[SqliteMigrationSafety.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/app/Support/SqliteMigrationSafety.php):** Uses `BEGIN IMMEDIATE` for atomic table rebuilds, toggling `foreign_keys = 0/1` strictly within the guarded rebuild block and verifying `integrity_check` and `foreign_key_check` before commit.
- **Migrated Service Write Paths:** `OrganizationMembershipService::runSerializedWrite()`, `GrnService` (`createDraftForShipment`, `recordIncrementalReceipt`, `recordWeightment`, `recordSampleAndQualityTest`, `finalizePhysicalGrn`, `recordCommercialDecision`, `supersedeGrn`), `ProduceInventoryService`, `PurchaseOrderLifecycleService`, `ReturnLifecycleService`, and `ShipmentService::markArrivedAtGate()`.

---

## 3. Multi-Process Concurrency, Crash Recovery & Benchmark Evidence

Executed via [Rem003ASqliteDurabilityAndConcurrencyTest.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/tests/Feature/Rem003ASqliteDurabilityAndConcurrencyTest.php) and [rem003a_worker.php](file:///c:/Users/Dilkhush%20Labana/Desktop/NXTperson%20website/tests/Support/rem003a_worker.php) on disposable file-backed SQLite databases (`4` tests, `4` passed, `160` assertions, `15,592 ms`):

1. **PRAGMAs, Nesting & Crash Recovery:** Verified `wal`, `synchronous=2`, `busy_timeout=5000`, `foreign_keys=1`; top-level `DB::afterCommit()` + subsequent rollback isolation; both nesting directions (`SqliteSerializedWrite` ↔ `DB::transaction()`) and 3-level nesting; FK violation rollback; and abrupt PDO termination rollback recovery.
2. **Multi-Process Worker Scenarios (`A`–`H` + `G2`):** Competing produce reservations (`1` succeeds, `1` `ValidationException`), duplicate shipment idempotency, concurrent RFQ creation (`1` succeeds, `1` `ValidationException`), concurrent FPO approval/posting/reversal (`1` succeeds each), concurrent FPO exception resolution (`1` succeeds, `1` `ValidationException`), concurrent GRN finalization & commercial decision (`1` succeeds each, `1` `ValidationException`), and FPO membership revocation race (`403` post-revocation).
3. **Root-Level `GrnService::supersedeGrn()`:** Verified at `transactionLevel() === 0` with nested `InventoryLedgerService::reverseGrnStock()`, confirming `STATUS_SUPERSEDED` and `grn_supersession_reversal` ledger entries commit cleanly.
4. **WAL vs `DELETE` Benchmark (`2` concurrent PHP workers × `10` serialized writes = `20` ops each, `0` errors):**
   - Latest full-suite run: `DELETE` (`p50=7.1 ms`, `p95=145.97 ms`, `wal_bytes=0`, `ok=20`) vs `WAL` (`p50=2.86 ms`, `p95=115.64 ms`, `wal_bytes=4214792`, `ok=20`).
   - Standalone run: `DELETE` (`p50=2.68 ms`, `p95=54.28 ms`) vs `WAL` (`p50=0.58 ms`, `p95=52.18 ms`).

---

## 4. Independent Review & Operational Caveats

- **`database-engineer` (`965255cc`, read-only):** Round 1 (`FAIL`) surfaced reversed `DatabaseTransactionsManager::commit()` args, `supersedeGrn()` manual `BEGIN IMMEDIATE` crash, `SqliteSerializedWrite` → `DB::transaction()` nesting crash, `GrnService` ToCToU/double-approval races, and `SqliteBackupService` WAL restore snapshot gaps. All were fixed and re-reviewed in Round 2 (`CONDITIONAL PASS`, zero Critical/High defects remaining), with the sole `AUD-007` closure condition (`test_grn_supersession_at_root_transaction_level` + tightened assertions) implemented and verified green in the `481/481` PHPUnit suite.
- **Operational Caveats Retained in `REM-003`:** Live database restore still requires maintenance mode and stopping all PHP-FPM/queue/scheduler writers (`AUD-008`); `AUD-008`, `AUD-009`, `AUD-020`, `AUD-022`, `AUD-023`, `AUD-030`, `AUD-006` (owner-gated), and `P00-049` remain open for subsequent `REM-003` batches. Production remains **NO-GO**.
