<?php

namespace Tests\Feature;

use App\Models\CommercialPayment;
use App\Models\Dispute;
use App\Models\InvoiceAdjustment;
use App\Models\RefundRequest;
use App\Support\SqliteMigrationSafety;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class Ops001Migration19And22ActorAttributionTest extends TestCase
{
    public function test_migration_19_and_22_enforce_restrict_on_all_actor_fks_preserve_data_and_allow_suspension(): void
    {
        $workDir = storage_path('app/ops001_m19_m22_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'actor_restrict.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            // Run migrations up to Migration 18 (right before Migration 19)
            $this->runMigrationsUpTo('2026_12_07_164000_make_commercial_payments_invoice_id_nullable');

            $actors = $this->seedDistinctUsers([
                'buyer', 'seller',
                'adj_issuer', 'adj_approver', 'adj_rejecter',
                'dispute_raiser', 'dispute_proposer', 'buyer_consenter', 'seller_consenter', 'dispute_resolver',
                'refund_initiator', 'refund_approver', 'refund_rejecter', 'refund_executor',
            ]);

            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-M19-'.uniqid(),
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'delivery_address' => 'Ahmedabad',
                'delivery_district' => 'Ahmedabad',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-M19-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'status' => 'issued',
                'issue_date' => '2026-12-07',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $paymentId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-M19-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $actors['buyer'],
                'recipient_user_id' => $actors['seller'],
                'amount' => '1000.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-M19-1',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $unlinkedAppliedRefundId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-M19-REFUND-LINK',
                'transaction_type' => 'refund',
                'is_advance' => false,
                'invoice_id' => null,
                'purchase_order_id' => $poId,
                'payer_user_id' => $actors['seller'],
                'recipient_user_id' => $actors['buyer'],
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-M19-REF-1',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $adjApprovedId = DB::table('invoice_adjustments')->insertGetId([
                'adjustment_number' => 'ADJ-M19-1',
                'invoice_id' => $invoiceId,
                'adjustment_type' => 'credit_note',
                'amount_paise' => 10000,
                'reason' => 'Approved credit note',
                'status' => 'applied',
                'issued_by' => $actors['adj_issuer'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $adjRejectedId = DB::table('invoice_adjustments')->insertGetId([
                'adjustment_number' => 'ADJ-M19-2',
                'invoice_id' => $invoiceId,
                'adjustment_type' => 'debit_note',
                'amount_paise' => 5000,
                'reason' => 'Rejected debit note',
                'status' => 'voided',
                'issued_by' => $actors['adj_issuer'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $disputeId = DB::table('disputes')->insertGetId([
                'dispute_number' => 'DSP-M19-1',
                'purchase_order_id' => $poId,
                'raised_by' => $actors['dispute_raiser'],
                'current_level' => 2,
                'category' => 'quality',
                'status' => 'resolved',
                'claimed_amount_paise' => 10000,
                'resolved_amount_paise' => 10000,
                'sla_due_at' => now()->addDays(3),
                'resolution_summary' => 'Resolved bilaterally',
                'resolved_by' => $actors['dispute_resolver'],
                'resolved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $beforeM19Pos = DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM19Adj = DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM19Disputes = DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            // Execute Migration 19
            $migration19 = require database_path('migrations/2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes.php');
            $migration19->up();

            // Verify all common pre-existing columns & unrelated tables preserved across Migration 19 rebuilds
            $afterM19Adj = DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $afterM19Disputes = DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $this->assertSame($beforeM19Pos, DB::table('purchase_orders')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());

            $m19AdjAdded = ['evidence_path', 'issuer_side', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason'];
            $this->assertCount(count($beforeM19Adj), $afterM19Adj);
            foreach ($beforeM19Adj as $i => $row) {
                $this->assertSame($row, array_diff_key($afterM19Adj[$i], array_flip($m19AdjAdded)));
                foreach ($m19AdjAdded as $col) {
                    $this->assertNull($afterM19Adj[$i][$col]);
                }
            }

            $m19DisputeAdded = ['proposed_amount_paise', 'proposed_by', 'proposed_side', 'buyer_consented_by', 'buyer_consented_at', 'seller_consented_by', 'seller_consented_at', 'applied_adjustment_id', 'applied_refund_id'];
            $this->assertCount(count($beforeM19Disputes), $afterM19Disputes);
            foreach ($beforeM19Disputes as $i => $row) {
                $this->assertSame($row, array_diff_key($afterM19Disputes[$i], array_flip($m19DisputeAdded)));
                foreach ($m19DisputeAdded as $col) {
                    $this->assertNull($afterM19Disputes[$i][$col]);
                }
            }

            // Populate Migration 19 actor attribution & relational columns
            DB::table('invoice_adjustments')->where('id', $adjApprovedId)->update([
                'approved_by' => $actors['adj_approver'],
                'approved_at' => now(),
            ]);
            DB::table('invoice_adjustments')->where('id', $adjRejectedId)->update([
                'rejected_by' => $actors['adj_rejecter'],
                'rejected_at' => now(),
                'rejection_reason' => 'Insufficient documentation',
            ]);
            DB::table('disputes')->where('id', $disputeId)->update([
                'proposed_amount_paise' => 10000,
                'proposed_by' => $actors['dispute_proposer'],
                'proposed_side' => 'buyer',
                'buyer_consented_by' => $actors['buyer_consenter'],
                'buyer_consented_at' => now(),
                'seller_consented_by' => $actors['seller_consenter'],
                'seller_consented_at' => now(),
                'applied_adjustment_id' => $adjApprovedId,
                'applied_refund_id' => $unlinkedAppliedRefundId,
            ]);

            $rfrApprovedId = DB::table('refund_requests')->insertGetId([
                'request_number' => 'RFR-M19-1',
                'commercial_payment_id' => $paymentId,
                'transaction_type' => 'refund',
                'amount_paise' => 10000,
                'reason' => 'Refund approved & executed',
                'status' => 'executed',
                'approval_tier' => 'ordinary',
                'initiated_by' => $actors['refund_initiator'],
                'approved_by' => $actors['refund_approver'],
                'approved_at' => now(),
                'executed_by' => $actors['refund_executor'],
                'executed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $rfrRejectedId = DB::table('refund_requests')->insertGetId([
                'request_number' => 'RFR-M19-2',
                'commercial_payment_id' => $paymentId,
                'transaction_type' => 'refund',
                'amount_paise' => 5000,
                'reason' => 'Refund rejected',
                'status' => 'rejected',
                'approval_tier' => 'ordinary',
                'initiated_by' => $actors['refund_initiator'],
                'rejected_by' => $actors['refund_rejecter'],
                'rejected_at' => now(),
                'rejection_reason' => 'Duplicate request',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('payment_allocations')->insert([
                'commercial_payment_id' => $paymentId,
                'invoice_id' => $invoiceId,
                'allocated_amount_paise' => 100000,
                'notes' => 'Full allocation M22',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('dispute_evidences')->insert([
                'dispute_id' => $disputeId,
                'uploaded_by' => $actors['dispute_raiser'],
                'file_path' => 'disputes/evidence-1.pdf',
                'description' => 'Quality inspection photo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('dispute_resolution_logs')->insert([
                'dispute_id' => $disputeId,
                'level' => 2,
                'action' => 'resolved',
                'actor_id' => $actors['dispute_resolver'],
                'notes' => 'Bilateral settlement logged',
                'created_at' => now(),
            ]);

            $this->seedSec06PaymentFixtures($actors['buyer'], $actors['seller'], $poId, $invoiceId);

            // Snapshot complete tables & schema objects before Migrations 20 -> 22
            $beforeM22Invoices = DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Payments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Allocations = DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Adj = DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Disputes = DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Evidences = DB::table('dispute_evidences')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Logs = DB::table('dispute_resolution_logs')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeM22Refunds = DB::table('refund_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            // Run Migrations 20 and 21 first, then snapshot triggers immediately before Migration 22
            $this->runMigrationsRange(
                '2026_12_07_180000_update_grn_immutability_triggers_for_supersession',
                '2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables'
            );
            $beforeTriggers = $this->getTriggerSnapshot();

            $migration22 = require database_path('migrations/2026_12_08_000002_restrict_financial_and_dispute_foreign_keys.php');
            $migration22->up();

            // PRAGMA foreign_key_check & integrity_check must pass; partial index & triggers preserved
            $this->assertSqliteHealthy();
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforeTriggers, $this->getTriggerSnapshot());

            // Complete row contents & primary keys preserved identically across rebuilds
            $this->assertSame($beforeM22Invoices, DB::table('invoices')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Payments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Allocations, DB::table('payment_allocations')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Adj, DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Disputes, DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Evidences, DB::table('dispute_evidences')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Logs, DB::table('dispute_resolution_logs')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Refunds, DB::table('refund_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());

            $this->assertSec06Enforcement($actors['buyer'], $actors['seller'], $poId, $invoiceId, 'M22-UP');

            // Verify exact ON DELETE actions via PRAGMA foreign_key_list
            $this->assertForeignKeyOnDelete('invoice_adjustments', 'approved_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('invoice_adjustments', 'rejected_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'proposed_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'buyer_consented_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'seller_consented_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'resolved_by', 'RESTRICT');

            // Task 010 approved policy: ON DELETE RESTRICT for verified_by, finalized_by, applied_adjustment_id, applied_refund_id
            $this->assertForeignKeyOnDelete('commercial_payments', 'verified_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('goods_receipt_notes', 'finalized_by', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'applied_adjustment_id', 'RESTRICT');
            $this->assertForeignKeyOnDelete('disputes', 'applied_refund_id', 'RESTRICT');

            // Preserve refund_requests RESTRICT behaviour
            foreach (['initiated_by', 'approved_by', 'rejected_by', 'executed_by', 'commercial_payment_id', 'executed_payment_id'] as $col) {
                $this->assertForeignKeyOnDelete('refund_requests', $col, 'RESTRICT');
            }

            // Attempting to delete ANY protected actor user must fail with FK exception and leave user + records unchanged
            $protectedActors = [
                'adj_approver',
                'adj_rejecter',
                'dispute_proposer',
                'buyer_consenter',
                'seller_consenter',
                'dispute_resolver',
                'refund_initiator',
                'refund_approver',
                'refund_rejecter',
                'refund_executor',
            ];

            foreach ($protectedActors as $actorKey) {
                $userId = $actors[$actorKey];
                try {
                    DB::table('users')->where('id', $userId)->delete();
                    $this->fail("Expected QueryException (ON DELETE RESTRICT) when deleting {$actorKey}.");
                } catch (QueryException $e) {
                    $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
                }

                $this->assertDatabaseHas('users', ['id' => $userId]);
            }

            // Verify all financial/dispute records remain completely unchanged after failed deletes
            $this->assertSame($beforeM22Adj, DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Disputes, DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeM22Refunds, DB::table('refund_requests')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());

            // Ordinary offboarding via suspension/deactivation succeeds and preserves historical attribution
            DB::table('users')->where('id', $actors['adj_approver'])->update(['status' => 'suspended']);
            $this->assertDatabaseHas('users', ['id' => $actors['adj_approver'], 'status' => 'suspended']);
            $this->assertDatabaseHas('invoice_adjustments', ['id' => $adjApprovedId, 'approved_by' => $actors['adj_approver']]);

            // Deleting commercial_payment referenced by disputes.applied_refund_id is now blocked (ON DELETE RESTRICT)
            try {
                DB::table('commercial_payments')->where('id', $unlinkedAppliedRefundId)->delete();
                $this->fail('Expected QueryException (ON DELETE RESTRICT) when deleting commercial payment referenced by disputes.applied_refund_id.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
            }
            $this->assertDatabaseHas('disputes', [
                'id' => $disputeId,
                'applied_refund_id' => $unlinkedAppliedRefundId,
                'resolved_by' => $actors['dispute_resolver'],
                'buyer_consented_by' => $actors['buyer_consenter'],
                'seller_consented_by' => $actors['seller_consenter'],
            ]);
            $this->assertSame(1, DB::table('refund_requests')->where('id', $rfrApprovedId)->count());
            $this->assertSame(1, DB::table('refund_requests')->where('id', $rfrRejectedId)->count());
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_task_010_restrict_enforcement_grn_preservation_and_eloquent_relationships(): void
    {
        $workDir = storage_path('app/ops001_task010_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'task010.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables');

            $buyerId = $this->seedUser('Buyer T10', 'buyer');
            $sellerId = $this->seedUser('Seller T10', 'supplier');
            $verifierId = $this->seedUser('Verifier T10', 'admin');
            $finalizerId = $this->seedUser('Finalizer T10', 'admin');
            $adjIssuerId = $this->seedUser('Adj Issuer T10', 'admin');
            $refundInitId = $this->seedUser('Ref Init T10', 'buyer');
            $refundRejecterId = $this->seedUser('Ref Rejecter T10', 'admin');

            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-T10-'.uniqid(),
                'buyer_id' => $buyerId,
                'seller_user_id' => $sellerId,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-T10-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $buyerId,
                'seller_user_id' => $sellerId,
                'item_description' => 'Seed',
                'quantity' => 10,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 1000,
                'total_amount' => 1000,
                'status' => 'issued',
                'issue_date' => '2026-12-08',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $verifiedPaymentId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-T10-VER',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '400.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-T10-VER',
                'payment_date' => '2026-12-08',
                'status' => 'verified',
                'verified_by' => $verifierId,
                'verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $nullablePaymentId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-T10-NULL',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-08',
                'status' => 'pending_verification',
                'verified_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $execPaymentId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-T10-EXEC',
                'transaction_type' => 'refund',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $sellerId,
                'recipient_user_id' => $buyerId,
                'amount' => '150.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-T10-EXEC',
                'payment_date' => '2026-12-08',
                'status' => 'verified',
                'verified_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $appliedRefundPayId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-T10-APPLIED-REF',
                'transaction_type' => 'refund',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $sellerId,
                'recipient_user_id' => $buyerId,
                'amount' => '250.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-T10-APPLIED',
                'payment_date' => '2026-12-08',
                'status' => 'verified',
                'verified_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $buyerOrgId = DB::table('buyer_organizations')->insertGetId([
                'name' => 'Org T10',
                'slug' => 'org-t10-'.uniqid(),
                'buyer_type' => 'processor',
                'contact_email' => 'orgt10@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
                'verification_status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $whId = DB::table('warehouses')->insertGetId([
                'name' => 'WH-T10',
                'code' => 'WH-T10-'.uniqid(),
                'owner_buyer_org_id' => $buyerOrgId,
                'operator_buyer_org_id' => $buyerOrgId,
                'district' => 'Anand',
                'state' => 'Gujarat',
                'address' => 'Anand',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $shipId = DB::table('shipments')->insertGetId([
                'shipment_number' => 'SHP-T10-'.uniqid(),
                'purchase_order_id' => $poId,
                'transporter_name' => 'Fast Freight',
                'vehicle_number' => 'GJ01AB1234',
                'driver_name' => 'Raju',
                'driver_phone' => '9876500000',
                'status' => 'delivered',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $grnFinalizedId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-T10-FIN',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'is_initial' => 1,
                'status' => 'finalized',
                'finalized_by' => $finalizerId,
                'finalized_at' => now(),
                'created_by' => $buyerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $grnNullableId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-T10-NULL',
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'is_initial' => 0,
                'status' => 'draft',
                'finalized_by' => null,
                'created_by' => $buyerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $appliedAdjId = DB::table('invoice_adjustments')->insertGetId([
                'adjustment_number' => 'ADJ-T10-1',
                'invoice_id' => $invoiceId,
                'adjustment_type' => 'credit_note',
                'amount_paise' => 5000,
                'reason' => 'Shortage',
                'status' => 'applied',
                'issued_by' => $adjIssuerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $disputeId = DB::table('disputes')->insertGetId([
                'dispute_number' => 'DSP-T10-1',
                'purchase_order_id' => $poId,
                'raised_by' => $buyerId,
                'current_level' => 1,
                'category' => 'quality',
                'status' => 'resolved',
                'claimed_amount_paise' => 5000,
                'resolved_amount_paise' => 5000,
                'sla_due_at' => now()->addDays(2),
                'applied_adjustment_id' => $appliedAdjId,
                'applied_refund_id' => $appliedRefundPayId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $refundId = DB::table('refund_requests')->insertGetId([
                'request_number' => 'RFR-T10-1',
                'commercial_payment_id' => $verifiedPaymentId,
                'transaction_type' => 'refund',
                'amount_paise' => 15000,
                'reason' => 'Rejected then executed test',
                'status' => 'rejected',
                'approval_tier' => 'ordinary',
                'initiated_by' => $refundInitId,
                'rejected_by' => $refundRejecterId,
                'rejected_at' => now(),
                'executed_payment_id' => $execPaymentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $beforeGrns = DB::table('goods_receipt_notes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeTriggers = $this->getTriggerSnapshot();
            $beforePayIdx = $this->getPartialIndexSql('unique_active_payment_ref');
            $beforeGrnIdx = $this->getPartialIndexSql('uq_initial_grn_per_context');

            $migration22 = require database_path('migrations/2026_12_08_000002_restrict_financial_and_dispute_foreign_keys.php');
            $migration22->up();

            // Verify preservation of rows, NULL values, indexes, triggers, and FK state
            $this->assertSqliteHealthy();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSame($beforeGrns, DB::table('goods_receipt_notes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeTriggers, $this->getTriggerSnapshot());
            $this->assertSame($beforePayIdx, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSame($beforeGrnIdx, $this->getPartialIndexSql('uq_initial_grn_per_context'));
            $this->assertNull(DB::table('commercial_payments')->where('id', $nullablePaymentId)->value('verified_by'));
            $this->assertNull(DB::table('goods_receipt_notes')->where('id', $grnNullableId)->value('finalized_by'));

            // Isolated ON DELETE RESTRICT checks for all 5 targets
            foreach ([
                ['users', $verifierId, 'commercial_payments.verified_by'],
                ['users', $finalizerId, 'goods_receipt_notes.finalized_by'],
                ['commercial_payments', $execPaymentId, 'refund_requests.executed_payment_id'],
                ['invoice_adjustments', $appliedAdjId, 'disputes.applied_adjustment_id'],
                ['commercial_payments', $appliedRefundPayId, 'disputes.applied_refund_id'],
            ] as [$table, $id, $label]) {
                try {
                    DB::table($table)->where('id', $id)->delete();
                    $this->fail("Expected QueryException (ON DELETE RESTRICT) for {$label}.");
                } catch (QueryException $e) {
                    $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
                }
                $this->assertDatabaseHas($table, ['id' => $id]);
            }

            // Eloquent relationship verification
            $disputeModel = Dispute::findOrFail($disputeId);
            $this->assertInstanceOf(InvoiceAdjustment::class, $disputeModel->appliedAdjustment);
            $this->assertSame($appliedAdjId, $disputeModel->appliedAdjustment->id);
            $this->assertInstanceOf(CommercialPayment::class, $disputeModel->appliedRefund);
            $this->assertSame($appliedRefundPayId, $disputeModel->appliedRefund->id);

            $refundModel = RefundRequest::findOrFail($refundId);
            $this->assertSame($refundRejecterId, $refundModel->rejecter->id);

            // Employee deactivation preserves attribution
            DB::table('users')->where('id', $verifierId)->update(['status' => 'suspended']);
            $this->assertDatabaseHas('commercial_payments', ['id' => $verifiedPaymentId, 'verified_by' => $verifierId]);
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_m19_and_m22_rollback_guards_reject_each_protected_condition_and_preserve_bookkeeping(): void
    {
        $workDir = storage_path('app/ops001_p00c_m19_m22_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'p00c_m19_m22.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables');

            $migrator = app('migrator');
            $migrator->setConnection('sqlite');
            $migrator->getRepository()->createRepository();
            $m22Path = database_path('migrations/2026_12_08_000002_restrict_financial_and_dispute_foreign_keys.php');
            $migrator->run([$m22Path]);

            $buyerId = $this->seedUser('Buyer P00C', 'buyer');
            $sellerId = $this->seedUser('Seller P00C', 'supplier');
            $actorId = $this->seedUser('Actor P00C', 'admin');
            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-P00C-'.uniqid(),
                'buyer_id' => $buyerId,
                'seller_user_id' => $sellerId,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 1. M22 down() must reject when finalized GRN without finalized_by exists, and roll back receipt cleanly
            $buyerOrgId = DB::table('buyer_organizations')->insertGetId([
                'name' => 'Org P00C',
                'slug' => 'org-p00c-'.uniqid(),
                'buyer_type' => 'processor',
                'contact_email' => 'orgp00c@example.test',
                'contact_phone' => '9876543210',
                'operating_address' => 'Anand',
                'district' => 'Anand',
                'state' => 'Gujarat',
                'verification_status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $whId = DB::table('warehouses')->insertGetId([
                'name' => 'WH-P00C',
                'code' => 'WH-P00C-'.uniqid(),
                'owner_buyer_org_id' => $buyerOrgId,
                'operator_buyer_org_id' => $buyerOrgId,
                'district' => 'Anand',
                'state' => 'Gujarat',
                'address' => 'Anand',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $shipId = DB::table('shipments')->insertGetId([
                'shipment_number' => 'SHP-P00C-'.uniqid(),
                'purchase_order_id' => $poId,
                'transporter_name' => 'Fast',
                'vehicle_number' => 'GJ01',
                'driver_name' => 'D',
                'driver_phone' => '9876543210',
                'status' => 'delivered',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $grnId = DB::table('goods_receipt_notes')->insertGetId([
                'grn_number' => 'GRN-P00C-'.uniqid(),
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'status' => 'draft',
                'finalized_by' => $actorId,
                'created_by' => $buyerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            try {
                $migrator->rollback([$m22Path], ['step' => 1]);
                $this->fail('Expected M22 down() to block on finalized_by attribution.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('goods_receipt_notes', $e->getMessage());
            }
            $this->assertTrue(DB::table('migrations')->where('migration', '2026_12_08_000002_restrict_financial_and_dispute_foreign_keys')->exists());
            $this->assertSame('rolled_back', DB::table('migration_commit_receipts')->where('migration', '2026_12_08_000002_restrict_financial_and_dispute_foreign_keys')->orderByDesc('id')->value('status'));
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();

            DB::table('goods_receipt_notes')->where('id', $grnId)->delete();

            // Unused M22 rolls back cleanly on a fresh state (with no finalized GRNs)
            $migrator->rollback([$m22Path], ['step' => 1]);
            $this->assertFalse(DB::table('migrations')->where('migration', '2026_12_08_000002_restrict_financial_and_dispute_foreign_keys')->exists());

            // Also verify finalized GRN with finalized_by = null blocks M22 down()
            $migrator->run([$m22Path]);
            DB::table('goods_receipt_notes')->insert([
                'grn_number' => 'GRN-P00C-FIN-'.uniqid(),
                'purchase_order_id' => $poId,
                'shipment_id' => $shipId,
                'warehouse_id' => $whId,
                'is_initial' => 0,
                'status' => 'finalized',
                'finalized_by' => null,
                'created_by' => $buyerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            try {
                $migrator->rollback([$m22Path], ['step' => 1]);
                $this->fail('Expected M22 down() to block on finalized GRN.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('goods_receipt_notes', $e->getMessage());
            } finally {
                SqliteMigrationSafety::clearOperationContext();
            }

            // Re-boot clean DB up to M19 to test all 16 M19 workflow columns & unused M19 down()
            app(\App\Services\SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            $dbPath2 = $workDir.DIRECTORY_SEPARATOR.'p00c_m19_only.sqlite';
            $this->bootDisposableSqlite($dbPath2);
            $this->runMigrationsUpTo('2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes');
            $buyerId = $this->seedUser('Buyer P00C2', 'buyer');
            $sellerId = $this->seedUser('Seller P00C2', 'supplier');
            $actorId = $this->seedUser('Actor P00C2', 'admin');
            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-P00C2-'.uniqid(),
                'buyer_id' => $buyerId,
                'seller_user_id' => $sellerId,
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Anand',
                'delivery_district' => 'Anand',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Test M19 down() independently against each of the 16 workflow columns + refund_requests
            $invId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-P00C-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $buyerId,
                'seller_user_id' => $sellerId,
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'status' => 'issued',
                'issue_date' => '2026-12-08',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $adjColumns = [
                'evidence_path' => 'adj/p.pdf',
                'issuer_side' => 'seller',
                'approved_by' => $actorId,
                'approved_at' => '2026-12-08 10:00:00',
                'rejected_by' => $actorId,
                'rejected_at' => '2026-12-08 10:00:00',
                'rejection_reason' => 'Invalid',
            ];
            $m19 = require database_path('migrations/2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes.php');
            foreach ($adjColumns as $col => $val) {
                $id = DB::table('invoice_adjustments')->insertGetId([
                    'adjustment_number' => 'ADJ-'.uniqid(),
                    'invoice_id' => $invId,
                    'adjustment_type' => 'credit_note',
                    'amount_paise' => 100,
                    'reason' => 'Test',
                    'status' => 'issued',
                    'issued_by' => $sellerId,
                    $col => $val,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                try {
                    $m19->down();
                    $this->fail("Expected M19 down() to reject non-NULL invoice_adjustments.{$col}.");
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString("invoice_adjustments.{$col}", $e->getMessage());
                }
                DB::table('invoice_adjustments')->where('id', $id)->delete();
            }

            $baseAdjId = DB::table('invoice_adjustments')->insertGetId([
                'adjustment_number' => 'ADJ-BASE-'.uniqid(),
                'invoice_id' => $invId,
                'adjustment_type' => 'credit_note',
                'amount_paise' => 100,
                'reason' => 'Base',
                'status' => 'issued',
                'issued_by' => $sellerId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $basePayId = DB::table('commercial_payments')->insertGetId([
                'payment_number' => 'PAY-BASE-'.uniqid(),
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'offline_cash',
                'payment_date' => '2026-12-08',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $disputeColumns = [
                'proposed_amount_paise' => 100,
                'proposed_by' => $buyerId,
                'proposed_side' => 'buyer',
                'buyer_consented_by' => $buyerId,
                'buyer_consented_at' => '2026-12-08 10:00:00',
                'seller_consented_by' => $sellerId,
                'seller_consented_at' => '2026-12-08 10:00:00',
                'applied_adjustment_id' => $baseAdjId,
                'applied_refund_id' => $basePayId,
            ];
            foreach ($disputeColumns as $col => $val) {
                $dId = DB::table('disputes')->insertGetId([
                    'dispute_number' => 'DSP-'.uniqid(),
                    'purchase_order_id' => $poId,
                    'raised_by' => $buyerId,
                    'current_level' => 1,
                    'category' => 'quality',
                    'status' => 'open',
                    'claimed_amount_paise' => 100,
                    'sla_due_at' => '2026-12-10 10:00:00',
                    $col => $val,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                try {
                    $m19->down();
                    $this->fail("Expected M19 down() to reject non-NULL disputes.{$col}.");
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString("disputes.{$col}", $e->getMessage());
                }
                DB::table('disputes')->where('id', $dId)->delete();
            }

            // Unused M19 down() succeeds and preserves pre-M19 baseAdjId row
            $m19->down();
            $this->assertFalse(DB::getSchemaBuilder()->hasTable('refund_requests'));
            $this->assertDatabaseHas('invoice_adjustments', ['id' => $baseAdjId]);
            $this->assertSqliteHealthy();
        } finally {
            SqliteMigrationSafety::clearOperationContext();
            app(\App\Services\SqliteMigrationPreflightService::class)->releaseLock();
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function seedUser(string $name, string $role): int
    {
        return DB::table('users')->insertGetId([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'.'.uniqid().'@example.test',
            'password' => bcrypt('Secret123!'),
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_migration_22_and_19_down_preserve_data_and_restore_previous_schema(): void
    {
        $workDir = storage_path('app/ops001_m19_m22_down_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'actor_down.sqlite';

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000002_restrict_financial_and_dispute_foreign_keys');

            $actors = $this->seedDistinctUsers(['buyer', 'seller', 'resolver']);
            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-M22-DOWN-'.uniqid(),
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Ahmedabad',
                'delivery_district' => 'Ahmedabad',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $disputeId = DB::table('disputes')->insertGetId([
                'dispute_number' => 'DSP-M22-DOWN-1',
                'purchase_order_id' => $poId,
                'raised_by' => $actors['buyer'],
                'current_level' => 1,
                'category' => 'quality',
                'status' => 'resolved',
                'claimed_amount_paise' => 1000,
                'resolved_amount_paise' => 1000,
                'sla_due_at' => now()->addDays(2),
                'resolved_by' => $actors['resolver'],
                'resolved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-M22-DOWN-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'status' => 'issued',
                'issue_date' => '2026-12-07',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->seedSec06PaymentFixtures($actors['buyer'], $actors['seller'], $poId, $invoiceId);

            $beforeDownPayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            $this->assertForeignKeyOnDelete('disputes', 'resolved_by', 'RESTRICT');

            // Under Phase 00-C rollback protection, M22 down() must abort when protected rows exist
            $migration22 = require database_path('migrations/2026_12_08_000002_restrict_financial_and_dispute_foreign_keys.php');
            try {
                $migration22->down();
                $this->fail('Expected RuntimeException blocking M22 down() when protected rows exist.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('2026_12_08_000002_restrict_financial_and_dispute_foreign_keys', $e->getMessage());
                $this->assertStringContainsString('Rollback blocked', $e->getMessage());
            }

            // Everything remains intact after rejected rollback
            $this->assertForeignKeyOnDelete('disputes', 'resolved_by', 'RESTRICT');
            $this->assertDatabaseHas('disputes', ['id' => $disputeId, 'resolved_by' => $actors['resolver']]);
            $this->assertSame($beforeDownPayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSqliteHealthy();

            // Clear protected rows to simulate an unused schema -> M22 down() and M19 down() succeed cleanly
            DB::table('commercial_payments')->delete();
            DB::table('invoices')->delete();
            DB::table('disputes')->delete();

            $migration22->down();

            $this->assertForeignKeyOnDelete('disputes', 'resolved_by', 'SET NULL');
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSqliteHealthy();

            $invoiceId2 = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-M22-DOWN2-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'status' => 'issued',
                'issue_date' => '2026-12-07',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->seedSec06PaymentFixtures($actors['buyer'], $actors['seller'], $poId, $invoiceId2);
            $this->assertSec06Enforcement($actors['buyer'], $actors['seller'], $poId, $invoiceId2, 'M22-DOWN');

            DB::table('commercial_payments')->delete();
            DB::table('invoices')->delete();

            $migration19 = require database_path('migrations/2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes.php');
            $migration19->down();

            $this->assertFalse(DB::getSchemaBuilder()->hasTable('refund_requests'));
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('invoice_adjustments', 'approved_by'));
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('disputes', 'buyer_consented_by'));
            $this->assertSqliteHealthy();
        } finally {
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_19_rolls_back_atomically_on_later_table_rebuild_fault_and_allows_clean_retry(): void
    {
        $workDir = storage_path('app/ops001_m19_fault_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m19_fault.sqlite';
        $injectFault = true;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_07_164000_make_commercial_payments_invoice_id_nullable');

            $actors = $this->seedDistinctUsers(['buyer', 'seller', 'issuer', 'raiser']);
            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-M19-FAULT-'.uniqid(),
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Ahmedabad',
                'delivery_district' => 'Ahmedabad',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-M19-FAULT-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'status' => 'issued',
                'issue_date' => '2026-12-07',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('invoice_adjustments')->insert([
                'adjustment_number' => 'ADJ-M19-FAULT-1',
                'invoice_id' => $invoiceId,
                'adjustment_type' => 'credit_note',
                'amount_paise' => 1000,
                'reason' => 'Before fault',
                'status' => 'issued',
                'issued_by' => $actors['issuer'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('disputes')->insert([
                'dispute_number' => 'DSP-M19-FAULT-1',
                'purchase_order_id' => $poId,
                'raised_by' => $actors['raiser'],
                'current_level' => 1,
                'category' => 'quality',
                'status' => 'open',
                'claimed_amount_paise' => 1000,
                'resolved_amount_paise' => 0,
                'sla_due_at' => now()->addDays(2),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $beforeAdj = DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeDisputes = DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, '__temp__disputes')) {
                    throw new RuntimeException('Injected fault during M19 __temp__disputes rebuild.');
                }
            });

            $migration19 = require database_path('migrations/2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes.php');

            try {
                $migration19->up();
                $this->fail('Expected injected fault on __temp__disputes.');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault during M19 __temp__disputes rebuild.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            $this->assertFalse(DB::getSchemaBuilder()->hasTable('refund_requests'));
            $this->assertFalse(DB::getSchemaBuilder()->hasColumn('invoice_adjustments', 'approved_by'));
            $this->assertSame($beforeAdj, DB::table('invoice_adjustments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeDisputes, DB::table('disputes')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();

            // Clean retry succeeds
            $migration19->up();
            $this->assertTrue(DB::getSchemaBuilder()->hasTable('refund_requests'));
            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('invoice_adjustments', 'approved_by'));
            $this->assertTrue(DB::getSchemaBuilder()->hasColumn('disputes', 'buyer_consented_by'));
            $this->assertSqliteHealthy();
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    public function test_migration_22_rolls_back_atomically_via_migrator_on_mid_migration_fault_and_allows_clean_retry(): void
    {
        $workDir = storage_path('app/ops001_m22_fault_'.uniqid());
        File::ensureDirectoryExists($workDir);
        $dbPath = $workDir.DIRECTORY_SEPARATOR.'m22_fault.sqlite';
        $injectFault = true;

        try {
            $this->bootDisposableSqlite($dbPath);
            $this->runMigrationsUpTo('2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables');

            $actors = $this->seedDistinctUsers(['buyer', 'seller']);
            $poId = DB::table('purchase_orders')->insertGetId([
                'po_number' => 'PO-M22-FAULT-'.uniqid(),
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'seller_type' => 'supplier',
                'item_type' => 'input_product',
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'delivery_address' => 'Ahmedabad',
                'delivery_district' => 'Ahmedabad',
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $invoiceId = DB::table('invoices')->insertGetId([
                'invoice_number' => 'INV-M22-FAULT-'.uniqid(),
                'purchase_order_id' => $poId,
                'buyer_id' => $actors['buyer'],
                'seller_user_id' => $actors['seller'],
                'item_description' => 'Seed',
                'quantity' => 5,
                'unit' => 'kg',
                'unit_price' => 100,
                'subtotal' => 500,
                'total_amount' => 500,
                'status' => 'issued',
                'issue_date' => '2026-12-07',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->seedSec06PaymentFixtures($actors['buyer'], $actors['seller'], $poId, $invoiceId);

            $beforePayments = DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all();
            $beforeIndexSql = $this->getPartialIndexSql('unique_active_payment_ref');

            $migrator = app('migrator');
            $repository = $migrator->getRepository();
            if (! $repository->repositoryExists()) {
                $repository->createRepository();
            }

            $m22Name = '2026_12_08_000002_restrict_financial_and_dispute_foreign_keys';
            $m22Path = database_path("migrations/{$m22Name}.php");

            DB::beforeExecuting(function (string $query) use (&$injectFault): void {
                if ($injectFault && str_contains($query, '__temp__commercial_payments')) {
                    throw new RuntimeException('Injected fault during M22 commercial_payments rebuild after invoices rebuilt.');
                }
            });

            try {
                $migrator->runPending([$m22Path]);
                $this->fail('Expected injected fault during M22 commercial_payments rebuild.');
            } catch (RuntimeException $e) {
                $this->assertSame('Injected fault during M22 commercial_payments rebuild after invoices rebuilt.', $e->getMessage());
            } finally {
                $injectFault = false;
            }

            // Earlier invoices rebuild was rolled back, partial index restored, no migration record written
            $this->assertForeignKeyOnDelete('invoices', 'purchase_order_id', 'CASCADE');
            $this->assertSame($beforePayments, DB::table('commercial_payments')->orderBy('id')->get()->map(fn ($r): array => (array) $r)->all());
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertFalse(DB::table('migrations')->where('migration', $m22Name)->exists());
            $this->assertZeroTempTables();
            $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
            $this->assertSqliteHealthy();

            // Clean retry via Migrator succeeds and records migration
            $migrator->runPending([$m22Path]);
            $this->assertForeignKeyOnDelete('invoices', 'purchase_order_id', 'RESTRICT');
            $this->assertForeignKeyOnDelete('commercial_payments', 'invoice_id', 'RESTRICT');
            $this->assertTrue(DB::table('migrations')->where('migration', $m22Name)->exists());
            $this->assertSame($beforeIndexSql, $this->getPartialIndexSql('unique_active_payment_ref'));
            $this->assertSqliteHealthy();
        } finally {
            $injectFault = false;
            DB::disconnect('sqlite');
            File::deleteDirectory($workDir);
        }
    }

    protected function assertForeignKeyOnDelete(string $table, string $column, string $expectedAction): void
    {
        $fk = collect(DB::select("PRAGMA foreign_key_list('{$table}')"))
            ->firstWhere('from', $column);
        $this->assertNotNull($fk, "Missing foreign key on {$table}.{$column}");
        $this->assertSame($expectedAction, strtoupper((string) $fk->on_delete), "Unexpected ON DELETE on {$table}.{$column}");
    }

    protected function bootDisposableSqlite(string $dbPath): void
    {
        touch($dbPath);
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $dbPath);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(realpath($dbPath), realpath((string) DB::connection()->getDatabaseName()));
        $this->assertNotSame(realpath(database_path('database.sqlite')), realpath($dbPath));
        $this->assertSame(1, (int) DB::scalar('PRAGMA foreign_keys'));
    }

    protected function getPartialIndexSql(string $indexName): string
    {
        $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'index' AND name = ?", [$indexName]);
        $this->assertNotNull($row, "Missing index [{$indexName}].");

        return (string) $row->sql;
    }

    /**
     * @return array<string, string>
     */
    protected function getTriggerSnapshot(): array
    {
        $rows = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'trigger' ORDER BY name");
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row->name] = (string) $row->sql;
        }

        return $out;
    }

    protected function assertSqliteHealthy(): void
    {
        $this->assertEmpty(DB::select('PRAGMA foreign_key_check'));
        $integrity = DB::select('PRAGMA integrity_check');
        $this->assertCount(1, $integrity);
        $this->assertSame('ok', $integrity[0]->integrity_check ?? null);
    }

    protected function assertZeroTempTables(): void
    {
        $temps = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '__temp__%'");
        $this->assertEmpty($temps, 'Found leftover __temp__* tables.');
    }

    protected function seedSec06PaymentFixtures(int $buyerId, int $sellerId, int $poId, int $invoiceId): void
    {
        DB::table('commercial_payments')->insert([
            [
                'payment_number' => 'PAY-SEC06-M22-REJ-SHARED',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-M22-SHARED',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-VER-SHARED',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-M22-SHARED',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-MULTIREJ-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '110.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-M22-MULTIREJ',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-MULTIREJ-2',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '110.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-M22-MULTIREJ',
                'payment_date' => '2026-12-07',
                'status' => 'rejected',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-EMPTY-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => '',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-EMPTY-2',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => '',
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-NULL-1',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'payment_number' => 'PAY-SEC06-M22-NULL-2',
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '50.00',
                'payment_method' => 'offline_cash',
                'transaction_reference' => null,
                'payment_date' => '2026-12-07',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    protected function assertSec06Enforcement(int $buyerId, int $sellerId, int $poId, int $invoiceId, string $tag): void
    {
        try {
            DB::table('commercial_payments')->insert([
                'payment_number' => "PAY-SEC06-{$tag}-DUP",
                'transaction_type' => 'payment',
                'is_advance' => false,
                'invoice_id' => $invoiceId,
                'purchase_order_id' => $poId,
                'payer_user_id' => $buyerId,
                'recipient_user_id' => $sellerId,
                'amount' => '100.00',
                'payment_method' => 'bank_transfer_neft',
                'transaction_reference' => 'UTR-SEC06-M22-SHARED',
                'payment_date' => '2026-12-07',
                'status' => 'pending_verification',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Expected QueryException for duplicate active transaction_reference.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }

        DB::table('commercial_payments')->insert([
            'payment_number' => "PAY-SEC06-{$tag}-RESUB",
            'transaction_type' => 'payment',
            'is_advance' => false,
            'invoice_id' => $invoiceId,
            'purchase_order_id' => $poId,
            'payer_user_id' => $buyerId,
            'recipient_user_id' => $sellerId,
            'amount' => '110.00',
            'payment_method' => 'bank_transfer_neft',
            'transaction_reference' => 'UTR-SEC06-M22-MULTIREJ',
            'payment_date' => '2026-12-07',
            'status' => 'pending_verification',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('commercial_payments')->where('payment_number', "PAY-SEC06-{$tag}-RESUB")->delete();
    }

    protected function runMigrationsUpTo(string $targetBaseName): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        foreach ($files as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            $migration = require $file;
            $migration->up();
            if ($base === $targetBaseName) {
                break;
            }
        }
    }

    protected function runMigrationsRange(string $startBaseName, string $endBaseName): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        $running = false;
        foreach ($files as $file) {
            $base = pathinfo($file, PATHINFO_FILENAME);
            if ($base === $startBaseName) {
                $running = true;
            }
            if ($running) {
                $migration = require $file;
                $migration->up();
            }
            if ($base === $endBaseName) {
                break;
            }
        }
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, int>
     */
    protected function seedDistinctUsers(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = DB::table('users')->insertGetId([
                'name' => 'User '.$key,
                'email' => $key.'.'.uniqid().'@example.test',
                'password' => bcrypt('Secret123!'),
                'role' => 'buyer',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $out;
    }
}
