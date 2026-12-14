<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            $schema->create('goods_receipt_notes', function (Blueprint $table) {
            $table->id();
            $table->string('grn_number', 50)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->foreignId('shipment_id')->constrained('shipments')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->boolean('is_initial')->default(true);
            $table->string('status', 30)->default('draft')->index(); // draft, finalized, superseded
            $table->string('commercial_status', 30)->default('pending')->index(); // pending, accepted, disputed
            $table->string('grn_hash', 128)->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('commercial_accepted_at')->nullable();
            $table->foreignId('commercial_accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('commercial_dispute_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $connection->statement('CREATE UNIQUE INDEX uq_initial_grn_per_context ON goods_receipt_notes (purchase_order_id, warehouse_id, shipment_id) WHERE is_initial = 1;');

        $schema->create('grn_line_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->foreignId('shipment_item_id')->nullable()->constrained('shipment_items')->nullOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->foreignId('produce_lot_id')->nullable()->constrained('produce_lots')->nullOnDelete();
            $table->string('item_description');
            $table->decimal('received_quantity', 14, 4);
            $table->decimal('accepted_quantity', 14, 4)->default(0);
            $table->decimal('rejected_quantity', 14, 4)->default(0);
            $table->decimal('quarantined_quantity', 14, 4)->default(0);
            $table->string('unit', 30)->default('kg');
            $table->string('assigned_grade', 40)->nullable();
            $table->bigInteger('deduction_amount_paise')->default(0);
            $table->boolean('posted_to_ledger')->default(false);
            $table->timestamps();
        });

        $schema->create('warehouse_weightments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->string('weighbridge_id', 80);
            $table->string('certificate_number', 100)->nullable();
            $table->decimal('gross_weight_kg', 14, 4);
            $table->decimal('tare_weight_kg', 14, 4);
            $table->decimal('net_weight_kg', 14, 4);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->string('evidence_path')->nullable();
            $table->timestamps();
        });

        $schema->create('warehouse_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->string('sample_code', 60)->unique();
            $table->string('seal_number', 60)->nullable();
            $table->foreignId('sampled_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('sampled_at');
            $table->timestamps();
        });

        $schema->create('warehouse_quality_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->foreignId('warehouse_sample_id')->nullable()->constrained('warehouse_samples')->nullOnDelete();
            $table->decimal('moisture_percent', 5, 2);
            $table->decimal('foreign_matter_percent', 5, 2)->default(0);
            $table->decimal('damaged_percent', 5, 2)->default(0);
            $table->string('assigned_grade', 40);
            $table->string('outcome', 30); // passed, conditional_deduction, quarantine, rejected
            $table->foreignId('tested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('tested_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $schema->create('grn_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->string('approval_type', 40); // physical_finalization, commercial_acceptance, revision_dual_auth
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->string('role_at_approval', 50);
            $table->text('remarks')->nullable();
            $table->timestamp('approved_at');
            $table->timestamps();
        });

        $connection->statement(<<<'SQL'
                CREATE TABLE grn_supersessions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    supersession_number VARCHAR(50) NOT NULL UNIQUE,
                    original_grn_id INTEGER NOT NULL UNIQUE REFERENCES goods_receipt_notes(id) ON DELETE RESTRICT,
                    replacement_grn_id INTEGER NOT NULL UNIQUE REFERENCES goods_receipt_notes(id) ON DELETE RESTRICT,
                    reason TEXT NOT NULL,
                    authorized_by INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                    secondary_authorized_by INTEGER NULL REFERENCES users(id) ON DELETE RESTRICT,
                    effective_at DATETIME NOT NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    CONSTRAINT chk_grn_distinct_ids CHECK (original_grn_id != replacement_grn_id)
                )
            SQL);

            $connection->unprepared(<<<'SQL'
                -- Parent GRN physical immutability (allows single commercial_status transition from pending)
                CREATE TRIGGER trg_prevent_finalized_grn_update
                BEFORE UPDATE ON goods_receipt_notes
                FOR EACH ROW
                WHEN OLD.status = 'finalized'
                 AND (
                     NEW.purchase_order_id != OLD.purchase_order_id
                     OR NEW.shipment_id != OLD.shipment_id
                     OR NEW.warehouse_id != OLD.warehouse_id
                     OR NEW.status != OLD.status
                     OR NEW.grn_hash IS NOT OLD.grn_hash
                     OR NEW.finalized_at IS NOT OLD.finalized_at
                     OR OLD.commercial_status != 'pending'
                 )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Finalized Goods Receipt Note physical fields are permanently immutable.');
                END;

                CREATE TRIGGER trg_prevent_finalized_grn_delete
                BEFORE DELETE ON goods_receipt_notes
                FOR EACH ROW
                WHEN OLD.status = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Finalized Goods Receipt Notes cannot be deleted.');
                END;

                -- Child table: grn_line_items
                CREATE TRIGGER trg_grn_items_insert_guard
                BEFORE INSERT ON grn_line_items
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot insert line items onto a finalized GRN.');
                END;

                CREATE TRIGGER trg_grn_items_update_guard
                BEFORE UPDATE ON grn_line_items
                FOR EACH ROW
                WHEN (
                    (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                    OR (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                )
                AND NOT (
                    OLD.posted_to_ledger = 0
                    AND NEW.posted_to_ledger = 1
                    AND NEW.goods_receipt_note_id = OLD.goods_receipt_note_id
                    AND NEW.received_quantity = OLD.received_quantity
                    AND NEW.accepted_quantity = OLD.accepted_quantity
                    AND NEW.rejected_quantity = OLD.rejected_quantity
                    AND NEW.quarantined_quantity = OLD.quarantined_quantity
                )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Finalized GRN line items cannot be modified, detached, or re-parented.');
                END;

                CREATE TRIGGER trg_grn_items_delete_guard
                BEFORE DELETE ON grn_line_items
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Line items on a finalized GRN cannot be deleted.');
                END;

                -- Child table: warehouse_weightments
                CREATE TRIGGER trg_grn_weightments_insert_guard
                BEFORE INSERT ON warehouse_weightments
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot attach weighments to a finalized GRN.');
                END;

                CREATE TRIGGER trg_grn_weightments_update_guard
                BEFORE UPDATE ON warehouse_weightments
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                  OR (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Weighments on a finalized GRN cannot be modified or re-parented.');
                END;

                CREATE TRIGGER trg_grn_weightments_delete_guard
                BEFORE DELETE ON warehouse_weightments
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Weighments on a finalized GRN cannot be deleted.');
                END;

                -- Child table: warehouse_samples
                CREATE TRIGGER trg_grn_samples_insert_guard
                BEFORE INSERT ON warehouse_samples
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot attach samples to a finalized GRN.');
                END;

                CREATE TRIGGER trg_grn_samples_update_guard
                BEFORE UPDATE ON warehouse_samples
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                  OR (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Samples on a finalized GRN cannot be modified or re-parented.');
                END;

                CREATE TRIGGER trg_grn_samples_delete_guard
                BEFORE DELETE ON warehouse_samples
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Samples on a finalized GRN cannot be deleted.');
                END;

                -- Child table: warehouse_quality_tests
                CREATE TRIGGER trg_grn_tests_insert_guard
                BEFORE INSERT ON warehouse_quality_tests
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot attach quality tests to a finalized GRN.');
                END;

                CREATE TRIGGER trg_grn_tests_update_guard
                BEFORE UPDATE ON warehouse_quality_tests
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                  OR (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Quality tests on a finalized GRN cannot be modified or re-parented.');
                END;

                CREATE TRIGGER trg_grn_tests_delete_guard
                BEFORE DELETE ON warehouse_quality_tests
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Quality tests on a finalized GRN cannot be deleted.');
                END;

                -- Child table: grn_approvals (allows commercial_acceptance post-finalization; blocks physical tampering)
                CREATE TRIGGER trg_grn_approvals_insert_guard
                BEFORE INSERT ON grn_approvals
                FOR EACH ROW
                WHEN NEW.approval_type != 'commercial_acceptance'
                 AND (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Physical approvals cannot be added post-finalization.');
                END;

                CREATE TRIGGER trg_grn_approvals_update_guard
                BEFORE UPDATE ON grn_approvals
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                  OR (SELECT status FROM goods_receipt_notes WHERE id = NEW.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Formal GRN approvals are permanently immutable.');
                END;

                CREATE TRIGGER trg_grn_approvals_delete_guard
                BEFORE DELETE ON grn_approvals
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = OLD.goods_receipt_note_id) = 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Formal GRN approvals cannot be deleted.');
                END;

                -- Supersession guards & append-only triggers
                CREATE TRIGGER trg_verify_supersession_context
                BEFORE INSERT ON grn_supersessions
                FOR EACH ROW
                WHEN (
                    SELECT purchase_order_id || ':' || warehouse_id || ':' || shipment_id
                    FROM goods_receipt_notes WHERE id = NEW.original_grn_id
                ) != (
                    SELECT purchase_order_id || ':' || warehouse_id || ':' || shipment_id
                    FROM goods_receipt_notes WHERE id = NEW.replacement_grn_id
                )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Replacement GRN must match the exact receipt context of the original GRN.');
                END;

                CREATE TRIGGER trg_verify_replacement_finalized
                BEFORE INSERT ON grn_supersessions
                FOR EACH ROW
                WHEN (SELECT status FROM goods_receipt_notes WHERE id = NEW.replacement_grn_id) != 'finalized'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Replacement GRN must be finalized before superseding an original.');
                END;

                CREATE TRIGGER trg_prevent_supersession_update
                BEFORE UPDATE ON grn_supersessions
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: grn_supersessions records are strictly append-only and cannot be updated.');
                END;

                CREATE TRIGGER trg_prevent_supersession_delete
                BEFORE DELETE ON grn_supersessions
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: grn_supersessions records are strictly append-only and cannot be deleted.');
                END;
            SQL);
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending()) {
                $migrationName = '2026_12_03_000007_create_universal_grn_and_qa_tables';
                foreach (['grn_supersessions', 'grn_approvals', 'warehouse_quality_tests', 'warehouse_samples', 'warehouse_weightments', 'grn_line_items', 'goods_receipt_notes'] as $table) {
                    if ($schema->hasTable($table)) {
                        $cnt = (int) $connection->table($table)->count();
                        if ($cnt > 0) {
                            throw new RuntimeException(
                                "Rollback blocked for [{$migrationName}]: table [{$table}] contains {$cnt} protected GRN/QA record(s). Dropping GRN/QA history is unsafe; use an authorized forward correction or verified backup restoration."
                            );
                        }
                    }
                }
            }

            $triggers = [
                'trg_prevent_supersession_delete',
                'trg_prevent_supersession_update',
                'trg_verify_replacement_finalized',
                'trg_verify_supersession_context',
                'trg_grn_approvals_delete_guard',
                'trg_grn_approvals_update_guard',
                'trg_grn_approvals_insert_guard',
                'trg_grn_tests_delete_guard',
                'trg_grn_tests_update_guard',
                'trg_grn_tests_insert_guard',
                'trg_grn_samples_delete_guard',
                'trg_grn_samples_update_guard',
                'trg_grn_samples_insert_guard',
                'trg_grn_weightments_delete_guard',
                'trg_grn_weightments_update_guard',
                'trg_grn_weightments_insert_guard',
                'trg_grn_items_delete_guard',
                'trg_grn_items_update_guard',
                'trg_grn_items_insert_guard',
                'trg_prevent_finalized_grn_delete',
                'trg_prevent_finalized_grn_update',
            ];
            foreach ($triggers as $trg) {
                $connection->unprepared("DROP TRIGGER IF EXISTS {$trg};");
            }

            $schema->dropIfExists('grn_supersessions');
            $schema->dropIfExists('grn_approvals');
            $schema->dropIfExists('warehouse_quality_tests');
            $schema->dropIfExists('warehouse_samples');
            $schema->dropIfExists('warehouse_weightments');
            $schema->dropIfExists('grn_line_items');
            $schema->dropIfExists('goods_receipt_notes');
        }, $this->getConnection());
    }
};
