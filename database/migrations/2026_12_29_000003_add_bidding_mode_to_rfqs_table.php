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
            Schema::table('rfqs', function (Blueprint $table): void {
                if (! Schema::hasColumn('rfqs', 'bidding_mode')) {
                    $table->string('bidding_mode', 16)->default('private')->after('status');
                }
            });

            if (DB::getDriverName() === 'sqlite') {
                DB::statement('CREATE INDEX IF NOT EXISTS idx_rfqs_bidding_status_item ON rfqs (bidding_mode, status, item_type)');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('rfqs', 'bidding_mode')
            && DB::table('rfqs')->where('bidding_mode', '!=', 'private')->exists()) {
            throw new RuntimeException('Cannot rollback rfqs.bidding_mode: non-private RFQ records exist.');
        }

        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS idx_rfqs_bidding_status_item');
            }

            Schema::table('rfqs', function (Blueprint $table): void {
                if (Schema::hasColumn('rfqs', 'bidding_mode')) {
                    $table->dropColumn('bidding_mode');
                }
            });
        });
    }
};
