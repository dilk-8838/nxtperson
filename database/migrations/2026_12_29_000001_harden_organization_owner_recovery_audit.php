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
            if (DB::getDriverName() === 'sqlite') {
                $duplicates = DB::select("
                    SELECT organization_type, organization_id, LOWER(TRIM(requester_email)) AS norm_email, COUNT(*) AS cnt
                    FROM organization_owner_recovery_requests
                    WHERE status = 'pending'
                    GROUP BY organization_type, organization_id, LOWER(TRIM(requester_email))
                    HAVING COUNT(*) > 1
                ");

                if (! empty($duplicates)) {
                    throw new RuntimeException('Cannot create uq_org_recovery_pending_target_email: duplicate pending organization recovery requests exist.');
                }
            }

            Schema::table('organization_owner_recovery_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('organization_owner_recovery_requests', 'recovery_mode')) {
                    $table->string('recovery_mode', 32)->default('additional_owner')->after('status');
                }
                if (! Schema::hasColumn('organization_owner_recovery_requests', 'granted_user_id')) {
                    $table->unsignedBigInteger('granted_user_id')->nullable()->after('reviewed_by')->index('idx_org_recovery_granted_user');
                }
                if (! Schema::hasColumn('organization_owner_recovery_requests', 'compromised_user_id')) {
                    $table->unsignedBigInteger('compromised_user_id')->nullable()->after('granted_user_id')->index('idx_org_recovery_compromised_user');
                }
                if (! Schema::hasColumn('organization_owner_recovery_requests', 'compromised_owner_email')) {
                    $table->string('compromised_owner_email')->nullable()->after('compromised_user_id');
                }
            });

            if (DB::getDriverName() === 'sqlite') {
                DB::statement("
                    CREATE UNIQUE INDEX IF NOT EXISTS uq_org_recovery_pending_target_email
                    ON organization_owner_recovery_requests (organization_type, organization_id, LOWER(TRIM(requester_email)))
                    WHERE status = 'pending'
                ");
            }

            if (! Schema::hasTable('organization_owner_recovery_audit_logs')) {
                Schema::create('organization_owner_recovery_audit_logs', function (Blueprint $table): void {
                    $table->id();
                    $table->foreignId('recovery_request_id')
                        ->constrained('organization_owner_recovery_requests')
                        ->restrictOnDelete();
                    $table->string('organization_type', 32);
                    $table->unsignedBigInteger('organization_id');
                    $table->string('action', 32);
                    $table->string('recovery_mode', 32);
                    $table->string('previous_status', 24);
                    $table->string('new_status', 24);
                    $table->foreignId('actor_user_id')
                        ->constrained('users')
                        ->restrictOnDelete();
                    $table->foreignId('granted_user_id')
                        ->nullable()
                        ->constrained('users')
                        ->restrictOnDelete();
                    $table->foreignId('compromised_user_id')
                        ->nullable()
                        ->constrained('users')
                        ->restrictOnDelete();
                    $table->string('compromised_owner_email')->nullable();
                    $table->integer('active_owner_count_before');
                    $table->integer('active_owner_count_after');
                    $table->text('resolution_notes');
                    $table->text('metadata_json')->nullable();
                    $table->timestamp('created_at')->useCurrent();

                    $table->index(['organization_type', 'organization_id', 'created_at'], 'idx_rec_audit_org_created');
                    $table->index(['recovery_request_id', 'id'], 'idx_rec_audit_req_id');
                });

                if (DB::getDriverName() === 'sqlite') {
                    DB::statement("
                        CREATE TRIGGER IF NOT EXISTS trg_org_owner_recovery_audit_no_update
                        BEFORE UPDATE ON organization_owner_recovery_audit_logs
                        BEGIN
                            SELECT RAISE(ABORT, 'organization_owner_recovery_audit_logs is append-only');
                        END
                    ");
                    DB::statement("
                        CREATE TRIGGER IF NOT EXISTS trg_org_owner_recovery_audit_no_delete
                        BEFORE DELETE ON organization_owner_recovery_audit_logs
                        BEGIN
                            SELECT RAISE(ABORT, 'organization_owner_recovery_audit_logs is append-only');
                        END
                    ");
                }
            }
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            if (Schema::hasTable('organization_owner_recovery_audit_logs')
                && DB::table('organization_owner_recovery_audit_logs')->exists()) {
                throw new RuntimeException('Cannot rollback organization_owner_recovery_audit_logs: audit records exist.');
            }
            if (Schema::hasColumn('organization_owner_recovery_requests', 'recovery_mode')
                && DB::table('organization_owner_recovery_requests')
                    ->where('recovery_mode', '!=', 'additional_owner')
                    ->orWhereNotNull('granted_user_id')
                    ->orWhereNotNull('compromised_user_id')
                    ->orWhereNotNull('compromised_owner_email')
                    ->exists()) {
                throw new RuntimeException('Cannot rollback organization_owner_recovery_requests recovery audit columns: populated records exist.');
            }

            if (DB::getDriverName() === 'sqlite') {
                DB::statement('DROP TRIGGER IF EXISTS trg_org_owner_recovery_audit_no_update');
                DB::statement('DROP TRIGGER IF EXISTS trg_org_owner_recovery_audit_no_delete');
                DB::statement('DROP INDEX IF EXISTS uq_org_recovery_pending_target_email');
            }

            Schema::dropIfExists('organization_owner_recovery_audit_logs');

            Schema::table('organization_owner_recovery_requests', function (Blueprint $table): void {
                if (Schema::hasColumn('organization_owner_recovery_requests', 'granted_user_id')) {
                    $table->dropIndex('idx_org_recovery_granted_user');
                }
                if (Schema::hasColumn('organization_owner_recovery_requests', 'compromised_user_id')) {
                    $table->dropIndex('idx_org_recovery_compromised_user');
                }

                $dropCols = array_filter([
                    'recovery_mode',
                    'granted_user_id',
                    'compromised_user_id',
                    'compromised_owner_email',
                ], fn (string $col): bool => Schema::hasColumn('organization_owner_recovery_requests', $col));

                if (! empty($dropCols)) {
                    $table->dropColumn($dropCols);
                }
            });
        }, verifyPreservedObjects: false);
    }
};
