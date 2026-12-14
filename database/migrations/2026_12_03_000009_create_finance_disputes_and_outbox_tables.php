<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    private const UNIQUE_ACTIVE_PAYMENT_REF_SQL = "CREATE UNIQUE INDEX IF NOT EXISTS unique_active_payment_ref ON commercial_payments (transaction_reference) WHERE transaction_reference IS NOT NULL AND transaction_reference != '' AND status != 'rejected'";

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('goods_receipt_note_id')->nullable()->after('purchase_order_id')->constrained('goods_receipt_notes')->nullOnDelete();
                $table->string('document_type', 40)->default('commercial_invoice')->after('invoice_number');
            });

            SqliteMigrationSafety::rebuildWithPartialIndex(
                $connection,
                'commercial_payments',
                'unique_active_payment_ref',
                self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
                function (): void {
                    Schema::table('commercial_payments', function (Blueprint $table) {
                        $table->foreignId('parent_payment_id')->nullable()->after('purchase_order_id')->constrained('commercial_payments')->restrictOnDelete();
                        $table->string('transaction_type', 30)->default('payment')->after('payment_number'); // payment, advance, refund, reversal
                        $table->boolean('is_advance')->default(false)->after('transaction_type');
                    });
                },
                createIfMissing: false,
                assumeExistsWhenPretending: true
            );

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commercial_payment_id')->constrained('commercial_payments')->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->bigInteger('allocated_amount_paise');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number', 50)->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('goods_receipt_note_id')->nullable()->constrained('goods_receipt_notes')->nullOnDelete();
            $table->string('adjustment_type', 40); // credit_note, debit_note, quality_deduction, tax_adjustment
            $table->bigInteger('amount_paise');
            $table->text('reason');
            $table->boolean('ca_sop_approved')->default(false);
            $table->string('status', 30)->default('issued'); // issued, applied, voided
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->string('dispute_number', 50)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('goods_receipt_note_id')->nullable()->constrained('goods_receipt_notes')->nullOnDelete();
            $table->foreignId('raised_by')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('current_level')->default(1); // 1=Operational(2d), 2=Org(3d), 3=NxtPerson Mediation(5d)
            $table->string('category', 40);
            $table->string('status', 30)->default('open')->index(); // open, under_review, escalated, resolved, closed
            $table->bigInteger('claimed_amount_paise')->default(0);
            $table->bigInteger('resolved_amount_paise')->default(0);
            $table->timestamp('sla_due_at');
            $table->text('resolution_summary')->nullable();
            $table->text('financial_consequence')->nullable();
            $table->text('inventory_consequence')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dispute_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained('disputes')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_path');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('dispute_resolution_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained('disputes')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('action', 60);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('notes');
            $table->timestamp('created_at')->useCurrent();
        });

            Schema::create('outbox_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_type', 100)->index();
                $table->string('aggregate_type', 60);
                $table->unsignedBigInteger('aggregate_id');
                $table->json('payload');
                $table->string('status', 30)->default('pending')->index(); // pending, processed, failed
                $table->unsignedInteger('attempts')->default(0);
                $table->text('last_error')->nullable();
                $table->timestamp('available_at')->useCurrent();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            if (! $connection->pretending()) {
                $migrationName = '2026_12_03_000009_create_finance_disputes_and_outbox_tables';
                foreach (['outbox_events', 'dispute_resolution_logs', 'dispute_evidences', 'disputes', 'invoice_adjustments', 'payment_allocations'] as $table) {
                    if (Schema::hasTable($table)) {
                        $cnt = (int) $connection->table($table)->count();
                        if ($cnt > 0) {
                            throw new RuntimeException(
                                "Rollback blocked for [{$migrationName}]: table [{$table}] contains {$cnt} protected financial/dispute/outbox record(s). Dropping history is unsafe; use an authorized forward correction or verified backup restoration."
                            );
                        }
                    }
                }

                $nonDefaultPayments = (int) $connection->table('commercial_payments')
                    ->where(function ($q): void {
                        $q->whereNotNull('parent_payment_id')
                            ->orWhere('transaction_type', '!=', 'payment')
                            ->orWhere('is_advance', '!=', 0);
                    })
                    ->count();
                if ($nonDefaultPayments > 0) {
                    throw new RuntimeException(
                        "Rollback blocked for [{$migrationName}]: table [commercial_payments] contains {$nonDefaultPayments} operational parent-linked/advance/refund/reversal record(s). Dropping columns is unsafe; use an authorized forward correction or verified backup restoration."
                    );
                }

                $nonDefaultInvoices = (int) $connection->table('invoices')
                    ->where(function ($q): void {
                        $q->whereNotNull('goods_receipt_note_id')
                            ->orWhere('document_type', '!=', 'commercial_invoice');
                    })
                    ->count();
                if ($nonDefaultInvoices > 0) {
                    throw new RuntimeException(
                        "Rollback blocked for [{$migrationName}]: table [invoices] contains {$nonDefaultInvoices} GRN-linked or non-default document_type record(s). Dropping columns is unsafe; use an authorized forward correction or verified backup restoration."
                    );
                }
            }

            Schema::dropIfExists('outbox_events');
            Schema::dropIfExists('dispute_resolution_logs');
            Schema::dropIfExists('dispute_evidences');
            Schema::dropIfExists('disputes');
            Schema::dropIfExists('invoice_adjustments');
            Schema::dropIfExists('payment_allocations');

            SqliteMigrationSafety::rebuildWithPartialIndex(
                $connection,
                'commercial_payments',
                'unique_active_payment_ref',
                self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
                function (): void {
                    Schema::table('commercial_payments', function (Blueprint $table) {
                        $table->dropConstrainedForeignId('parent_payment_id');
                        $table->dropColumn(['transaction_type', 'is_advance']);
                    });
                },
                createIfMissing: false,
                assumeExistsWhenPretending: true
            );

            Schema::table('invoices', function (Blueprint $table) {
                $table->dropConstrainedForeignId('goods_receipt_note_id');
                $table->dropColumn('document_type');
            });
        });
    }
};
