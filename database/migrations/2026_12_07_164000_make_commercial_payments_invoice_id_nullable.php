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
            SqliteMigrationSafety::rebuildWithPartialIndex(
                $connection,
                'commercial_payments',
                'unique_active_payment_ref',
                self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
                function (): void {
                    Schema::table('commercial_payments', function (Blueprint $table) {
                        $table->unsignedBigInteger('invoice_id')->nullable()->change();
                    });
                },
                createIfMissing: true
            );
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $nullCount = $connection->table('commercial_payments')->whereNull('invoice_id')->count();
            if ($nullCount > 0) {
                throw new \RuntimeException(
                    "Cannot rollback commercial_payments.invoice_id to NOT NULL: {$nullCount} unlinked advance payment record(s) with invoice_id = NULL exist. Archive or reconcile them before rolling back."
                );
            }

            SqliteMigrationSafety::rebuildWithPartialIndex(
                $connection,
                'commercial_payments',
                'unique_active_payment_ref',
                self::UNIQUE_ACTIVE_PAYMENT_REF_SQL,
                function (): void {
                    Schema::table('commercial_payments', function (Blueprint $table) {
                        $table->unsignedBigInteger('invoice_id')->nullable(false)->change();
                    });
                },
                createIfMissing: true
            );
        });
    }
};
