<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enforces replay protection: active or verified transaction references must be unique.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $duplicates = DB::select("SELECT transaction_reference, COUNT(*) AS cnt FROM commercial_payments WHERE transaction_reference IS NOT NULL AND transaction_reference != '' AND status != 'rejected' GROUP BY transaction_reference HAVING cnt > 1");
            if ($duplicates !== []) {
                throw new \RuntimeException('Precondition failed: duplicate active commercial_payments.transaction_reference values detected (' . count($duplicates) . ' group(s)). Resolve duplicates before creating unique_active_payment_ref.');
            }

            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS unique_active_payment_ref ON commercial_payments (transaction_reference) WHERE transaction_reference IS NOT NULL AND transaction_reference != '' AND status != 'rejected'");
        } else {
            Schema::table('commercial_payments', function ($table) {
                $table->index(['transaction_reference', 'status'], 'idx_payments_ref_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS unique_active_payment_ref');
        } else {
            Schema::table('commercial_payments', function ($table) {
                $table->dropIndex('idx_payments_ref_status');
            });
        }
    }
};
