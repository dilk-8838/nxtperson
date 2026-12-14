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

    private const UNIQUE_INITIAL_GRN_SQL = "CREATE UNIQUE INDEX uq_initial_grn_per_context ON goods_receipt_notes (purchase_order_id, warehouse_id, shipment_id) WHERE is_initial = 1";

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['purchase_order_id']);
            $table->dropForeign(['buyer_id']);
            $table->dropForeign(['seller_user_id']);

            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->restrictOnDelete();
            $table->foreign('buyer_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('seller_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        SqliteMigrationSafety::rebuildWithPartialIndex(
            $connection,
            'commercial_payments',
            'unique_active_payment_ref',
            self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
            function (): void {
                Schema::table('commercial_payments', function (Blueprint $table): void {
                    $table->dropForeign(['invoice_id']);
                    $table->dropForeign(['purchase_order_id']);
                    $table->dropForeign(['payer_user_id']);
                    $table->dropForeign(['recipient_user_id']);
                    $table->dropForeign(['verified_by']);

                    $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
                    $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->restrictOnDelete();
                    $table->foreign('payer_user_id')->references('id')->on('users')->restrictOnDelete();
                    $table->foreign('recipient_user_id')->references('id')->on('users')->restrictOnDelete();
                    $table->foreign('verified_by')->references('id')->on('users')->restrictOnDelete();
                });
            },
            createIfMissing: true
        );

        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->dropForeign(['commercial_payment_id']);
            $table->dropForeign(['invoice_id']);

            $table->foreign('commercial_payment_id')->references('id')->on('commercial_payments')->restrictOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
        });

        Schema::table('invoice_adjustments', function (Blueprint $table): void {
            $table->dropForeign(['invoice_id']);
            $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
        });

        Schema::table('disputes', function (Blueprint $table): void {
            $table->dropForeign(['purchase_order_id']);
            $table->dropForeign(['resolved_by']);
            $table->dropForeign(['applied_adjustment_id']);
            $table->dropForeign(['applied_refund_id']);

            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->restrictOnDelete();
            $table->foreign('resolved_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('applied_adjustment_id')->references('id')->on('invoice_adjustments')->restrictOnDelete();
            $table->foreign('applied_refund_id')->references('id')->on('commercial_payments')->restrictOnDelete();
        });

        $grnTriggers = $connection->select(
            "SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND sql IS NOT NULL AND (tbl_name = 'goods_receipt_notes' OR lower(sql) LIKE '%goods_receipt_notes%') ORDER BY name"
        );
        foreach ($grnTriggers as $trigger) {
            $connection->unprepared('DROP TRIGGER IF EXISTS "'.$trigger->name.'";');
        }
        SqliteMigrationSafety::rebuildWithPartialIndex(
            $connection,
            'goods_receipt_notes',
            'uq_initial_grn_per_context',
            self::UNIQUE_INITIAL_GRN_SQL,
            function (): void {
                Schema::table('goods_receipt_notes', function (Blueprint $table): void {
                    $table->dropForeign(['finalized_by']);
                    $table->foreign('finalized_by')->references('id')->on('users')->restrictOnDelete();
                });
            },
            createIfMissing: true
        );
        foreach ($grnTriggers as $trigger) {
            $connection->unprepared($trigger->sql.';');
        }

        Schema::table('dispute_evidences', function (Blueprint $table): void {
            $table->dropForeign(['dispute_id']);
            $table->foreign('dispute_id')->references('id')->on('disputes')->restrictOnDelete();
        });

        Schema::table('dispute_resolution_logs', function (Blueprint $table): void {
            $table->dropForeign(['dispute_id']);
            $table->foreign('dispute_id')->references('id')->on('disputes')->restrictOnDelete();
        });
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            if (! $connection->pretending()) {
                $migrationName = '2026_12_08_000002_restrict_financial_and_dispute_foreign_keys';
                foreach (['invoices', 'commercial_payments', 'payment_allocations', 'invoice_adjustments', 'disputes', 'dispute_evidences', 'dispute_resolution_logs'] as $table) {
                    $cnt = (int) $connection->table($table)->count();
                    if ($cnt > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [{$table}] contains {$cnt} protected record(s). Weakening RESTRICT foreign keys to CASCADE/SET NULL violates retention policy; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                $grnProtected = (int) $connection->table('goods_receipt_notes')
                    ->where(function ($q): void {
                        $q->whereNotNull('finalized_by')
                            ->orWhereIn('status', ['finalized', 'superseded']);
                    })
                    ->count();
                if ($grnProtected > 0) {
                    throw new RuntimeException(
                        "Rollback blocked for [{$migrationName}]: table [goods_receipt_notes] contains {$grnProtected} finalized/superseded or finalized_by-attributed record(s). Weakening RESTRICT foreign keys violates retention policy; use an authorized forward correction or verified backup restoration."
                    );
                }
            }

            Schema::table('dispute_resolution_logs', function (Blueprint $table): void {
            $table->dropForeign(['dispute_id']);
            $table->foreign('dispute_id')->references('id')->on('disputes')->cascadeOnDelete();
        });

        Schema::table('dispute_evidences', function (Blueprint $table): void {
            $table->dropForeign(['dispute_id']);
            $table->foreign('dispute_id')->references('id')->on('disputes')->cascadeOnDelete();
        });

        $grnTriggers = $connection->select(
            "SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND sql IS NOT NULL AND (tbl_name = 'goods_receipt_notes' OR lower(sql) LIKE '%goods_receipt_notes%') ORDER BY name"
        );
        foreach ($grnTriggers as $trigger) {
            $connection->unprepared('DROP TRIGGER IF EXISTS "'.$trigger->name.'";');
        }
        SqliteMigrationSafety::rebuildWithPartialIndex(
            $connection,
            'goods_receipt_notes',
            'uq_initial_grn_per_context',
            self::UNIQUE_INITIAL_GRN_SQL,
            function (): void {
                Schema::table('goods_receipt_notes', function (Blueprint $table): void {
                    $table->dropForeign(['finalized_by']);
                    $table->foreign('finalized_by')->references('id')->on('users')->nullOnDelete();
                });
            },
            createIfMissing: true
        );
        foreach ($grnTriggers as $trigger) {
            $connection->unprepared($trigger->sql.';');
        }

        Schema::table('disputes', function (Blueprint $table): void {
            $table->dropForeign(['purchase_order_id']);
            $table->dropForeign(['resolved_by']);
            $table->dropForeign(['applied_adjustment_id']);
            $table->dropForeign(['applied_refund_id']);

            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->cascadeOnDelete();
            $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('applied_adjustment_id')->references('id')->on('invoice_adjustments')->nullOnDelete();
            $table->foreign('applied_refund_id')->references('id')->on('commercial_payments')->nullOnDelete();
        });

        Schema::table('invoice_adjustments', function (Blueprint $table): void {
            $table->dropForeign(['invoice_id']);
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
        });

        Schema::table('payment_allocations', function (Blueprint $table): void {
            $table->dropForeign(['commercial_payment_id']);
            $table->dropForeign(['invoice_id']);

            $table->foreign('commercial_payment_id')->references('id')->on('commercial_payments')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
        });

        SqliteMigrationSafety::rebuildWithPartialIndex(
            $connection,
            'commercial_payments',
            'unique_active_payment_ref',
            self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
            function (): void {
                Schema::table('commercial_payments', function (Blueprint $table): void {
                    $table->dropForeign(['invoice_id']);
                    $table->dropForeign(['purchase_order_id']);
                    $table->dropForeign(['payer_user_id']);
                    $table->dropForeign(['recipient_user_id']);
                    $table->dropForeign(['verified_by']);

                    $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
                    $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->cascadeOnDelete();
                    $table->foreign('payer_user_id')->references('id')->on('users')->cascadeOnDelete();
                    $table->foreign('recipient_user_id')->references('id')->on('users')->cascadeOnDelete();
                    $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
                });
            },
            createIfMissing: true
        );

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropForeign(['purchase_order_id']);
            $table->dropForeign(['buyer_id']);
            $table->dropForeign(['seller_user_id']);

            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->cascadeOnDelete();
            $table->foreign('buyer_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('seller_user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        });
    }
};
