<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_finalized_grn_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_superseded_grn_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_grn_items_update_guard;');

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_prevent_finalized_grn_update
                BEFORE UPDATE ON goods_receipt_notes
                FOR EACH ROW
                WHEN OLD.status = 'finalized'
                 AND NOT (
                     NEW.status = 'superseded'
                     AND NEW.purchase_order_id = OLD.purchase_order_id
                     AND NEW.shipment_id = OLD.shipment_id
                     AND NEW.warehouse_id = OLD.warehouse_id
                     AND NEW.grn_hash IS OLD.grn_hash
                     AND NEW.finalized_at IS OLD.finalized_at
                     AND NEW.commercial_status = OLD.commercial_status
                     AND EXISTS (SELECT 1 FROM grn_supersessions WHERE original_grn_id = OLD.id)
                 )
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
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_prevent_superseded_grn_update
                BEFORE UPDATE ON goods_receipt_notes
                FOR EACH ROW
                WHEN OLD.status = 'superseded'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Superseded Goods Receipt Notes are permanently immutable.');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_grn_items_update_guard
                BEFORE UPDATE ON grn_line_items
                FOR EACH ROW
                WHEN EXISTS (
                    SELECT 1 FROM goods_receipt_notes g
                    WHERE g.id = OLD.goods_receipt_note_id AND g.status IN ('finalized', 'superseded')
                )
                AND NOT (
                    OLD.posted_to_ledger = 0
                    AND NEW.posted_to_ledger = 1
                    AND NEW.goods_receipt_note_id = OLD.goods_receipt_note_id
                    AND NEW.received_quantity = OLD.received_quantity
                    AND NEW.accepted_quantity = OLD.accepted_quantity
                    AND NEW.rejected_quantity = OLD.rejected_quantity
                    AND NEW.quarantined_quantity = OLD.quarantined_quantity
                    AND NEW.assigned_grade IS OLD.assigned_grade
                    AND NEW.deduction_amount_paise = OLD.deduction_amount_paise
                )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Finalized GRN line items cannot be modified.');
                END;
            SQL);
        }, $this->getConnection(), verifyPreservedObjects: false);
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_finalized_grn_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_superseded_grn_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_grn_items_update_guard;');

            $connection->unprepared(<<<'SQL'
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
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_grn_items_update_guard
                BEFORE UPDATE ON grn_line_items
                FOR EACH ROW
                WHEN EXISTS (
                    SELECT 1 FROM goods_receipt_notes g
                    WHERE g.id = OLD.goods_receipt_note_id AND g.status = 'finalized'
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
                    SELECT RAISE(ABORT, 'Integrity Error: Finalized GRN line items cannot be modified.');
                END;
            SQL);
        }, $this->getConnection(), verifyPreservedObjects: false);
    }
};
