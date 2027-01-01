<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            Schema::table('refund_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('refund_requests', 'idempotency_key')) {
                    $table->string('idempotency_key', 128)->nullable()->after('request_number');
                }
                if (! Schema::hasColumn('refund_requests', 'idempotency_payload_hash')) {
                    $table->string('idempotency_payload_hash', 64)->nullable()->after('idempotency_key');
                }
            });

            if (DB::getDriverName() === 'sqlite') {
                DB::statement("
                    CREATE UNIQUE INDEX IF NOT EXISTS uq_refund_requests_payment_idem_key
                    ON refund_requests (commercial_payment_id, idempotency_key)
                    WHERE idempotency_key IS NOT NULL
                ");
            }
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (Schema::hasColumn('refund_requests', 'idempotency_key')
                && DB::table('refund_requests')
                    ->whereNotNull('idempotency_key')
                    ->orWhereNotNull('idempotency_payload_hash')
                    ->exists()) {
                throw new RuntimeException('Cannot rollback refund_requests idempotency columns: populated idempotency data exists.');
            }

            if (DB::getDriverName() === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS uq_refund_requests_payment_idem_key');
                DB::statement('DROP INDEX IF EXISTS uq_refund_requests_idempotency_key');
            }

            Schema::table('refund_requests', function (Blueprint $table): void {
                $drop = array_filter(
                    ['idempotency_key', 'idempotency_payload_hash'],
                    fn (string $c): bool => Schema::hasColumn('refund_requests', $c)
                );
                if (! empty($drop)) {
                    $table->dropColumn($drop);
                }
            });
        }, verifyPreservedObjects: false);
    }
};
