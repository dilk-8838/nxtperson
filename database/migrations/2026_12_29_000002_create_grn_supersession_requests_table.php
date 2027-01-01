<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (! Schema::hasTable('grn_supersession_requests')) {
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement("
                        CREATE TABLE grn_supersession_requests (
                            id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                            request_number VARCHAR(64) NOT NULL UNIQUE,
                            original_grn_id INTEGER NOT NULL,
                            replacement_grn_id INTEGER NOT NULL,
                            status VARCHAR(24) NOT NULL DEFAULT 'pending_approval',
                            reason TEXT NOT NULL,
                            requested_by INTEGER NOT NULL,
                            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                            reviewed_by INTEGER NULL,
                            reviewed_at DATETIME NULL,
                            decision_notes TEXT NULL,
                            grn_supersession_id INTEGER NULL UNIQUE,
                            executed_at DATETIME NULL,
                            created_at DATETIME NULL,
                            updated_at DATETIME NULL,
                            CHECK (original_grn_id <> replacement_grn_id),
                            CHECK (reviewed_by IS NULL OR reviewed_by <> requested_by),
                            CHECK (status IN ('pending_approval', 'executed', 'rejected')),
                            FOREIGN KEY (original_grn_id) REFERENCES goods_receipt_notes(id) ON DELETE RESTRICT,
                            FOREIGN KEY (replacement_grn_id) REFERENCES goods_receipt_notes(id) ON DELETE RESTRICT,
                            FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT,
                            FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE RESTRICT,
                            FOREIGN KEY (grn_supersession_id) REFERENCES grn_supersessions(id) ON DELETE RESTRICT
                        )
                    ");

                    DB::statement("
                        CREATE UNIQUE INDEX IF NOT EXISTS uq_grn_sup_req_pending_orig
                        ON grn_supersession_requests (original_grn_id)
                        WHERE status = 'pending_approval'
                    ");
                    DB::statement("
                        CREATE UNIQUE INDEX IF NOT EXISTS uq_grn_sup_req_pending_repl
                        ON grn_supersession_requests (replacement_grn_id)
                        WHERE status = 'pending_approval'
                    ");
                    DB::statement('CREATE INDEX IF NOT EXISTS idx_grn_sup_req_status_orig ON grn_supersession_requests (status, original_grn_id)');
                    DB::statement('CREATE INDEX IF NOT EXISTS idx_grn_sup_req_repl ON grn_supersession_requests (replacement_grn_id)');
                    DB::statement('CREATE INDEX IF NOT EXISTS idx_grn_sup_req_req_by ON grn_supersession_requests (requested_by)');
                    DB::statement('CREATE INDEX IF NOT EXISTS idx_grn_sup_req_rev_by ON grn_supersession_requests (reviewed_by)');

                    DB::statement("
                        CREATE TRIGGER IF NOT EXISTS trg_grn_sup_req_no_update_final
                        BEFORE UPDATE ON grn_supersession_requests
                        WHEN OLD.status IN ('executed', 'rejected')
                        BEGIN
                            SELECT RAISE(ABORT, 'Finalized grn_supersession_requests rows are immutable');
                        END
                    ");
                    DB::statement("
                        CREATE TRIGGER IF NOT EXISTS trg_grn_sup_req_no_update_core
                        BEFORE UPDATE ON grn_supersession_requests
                        WHEN NEW.original_grn_id <> OLD.original_grn_id
                          OR NEW.replacement_grn_id <> OLD.replacement_grn_id
                          OR NEW.requested_by <> OLD.requested_by
                          OR NEW.reason <> OLD.reason
                        BEGIN
                            SELECT RAISE(ABORT, 'Core fields of grn_supersession_requests are immutable');
                        END
                    ");
                    DB::statement("
                        CREATE TRIGGER IF NOT EXISTS trg_grn_sup_req_no_delete
                        BEFORE DELETE ON grn_supersession_requests
                        BEGIN
                            SELECT RAISE(ABORT, 'grn_supersession_requests rows cannot be deleted');
                        END
                    ");
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('grn_supersession_requests')
            && DB::table('grn_supersession_requests')->exists()) {
            throw new RuntimeException('Cannot rollback grn_supersession_requests: supersession request records exist.');
        }

        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('DROP TRIGGER IF EXISTS trg_grn_sup_req_no_update_final');
                DB::statement('DROP TRIGGER IF EXISTS trg_grn_sup_req_no_update_core');
                DB::statement('DROP TRIGGER IF EXISTS trg_grn_sup_req_no_delete');
            }

            Schema::dropIfExists('grn_supersession_requests');
        });
    }
};
