<?php

declare(strict_types=1);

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
        if (! Schema::hasTable('distributor_verification_logs')) {
            return;
        }

        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            Schema::table('distributor_verification_logs', function (Blueprint $table): void {
                $table->index('distributor_id', 'idx_dist_verif_logs_distributor_id');
                $table->index('actor_id', 'idx_dist_verif_logs_actor_id');
            });

            if (DB::getDriverName() === 'sqlite') {
                DB::unprepared("
                    CREATE TRIGGER IF NOT EXISTS trg_dist_verif_logs_no_update
                    BEFORE UPDATE ON distributor_verification_logs
                    BEGIN
                        SELECT RAISE(ABORT, 'distributor_verification_logs is append-only');
                    END
                ");
                DB::unprepared("
                    CREATE TRIGGER IF NOT EXISTS trg_dist_verif_logs_no_delete
                    BEFORE DELETE ON distributor_verification_logs
                    BEGIN
                        SELECT RAISE(ABORT, 'distributor_verification_logs is append-only');
                    END
                ");
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('distributor_verification_logs')) {
            return;
        }

        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (DB::table('distributor_verification_logs')->exists()) {
                throw new RuntimeException('Cannot rollback distributor_verification_logs hardening: audit records exist.');
            }

            if (DB::getDriverName() === 'sqlite') {
                DB::statement('DROP TRIGGER IF EXISTS trg_dist_verif_logs_no_update');
                DB::statement('DROP TRIGGER IF EXISTS trg_dist_verif_logs_no_delete');
            }

            Schema::table('distributor_verification_logs', function (Blueprint $table): void {
                $table->dropIndex('idx_dist_verif_logs_distributor_id');
                $table->dropIndex('idx_dist_verif_logs_actor_id');
            });
        }, verifyPreservedObjects: false);
    }
};
