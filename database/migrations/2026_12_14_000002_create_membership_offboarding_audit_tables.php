<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $schema->hasTable('membership_offboarding_audit_logs')) {
                $schema->create('membership_offboarding_audit_logs', function (Blueprint $table): void {
                    $table->id();
                    $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
                    $table->foreignId('target_user_id')->constrained('users')->restrictOnDelete();
                    $table->string('membership_type', 64);
                    $table->unsignedBigInteger('membership_id');
                    $table->string('organization_type', 64);
                    $table->unsignedBigInteger('organization_id');
                    $table->string('action', 50);
                    $table->string('previous_status', 20)->nullable();
                    $table->string('new_status', 20);
                    $table->string('previous_role', 50)->nullable();
                    $table->string('new_role', 50)->nullable();
                    $table->json('pending_items_summary')->nullable();
                    $table->boolean('escalated_flag')->default(false);
                    $table->text('reason')->nullable();
                    $table->timestamp('created_at')->useCurrent();

                    $table->index(['membership_type', 'membership_id'], 'idx_mobal_membership');
                    $table->index(['organization_type', 'organization_id'], 'idx_mobal_org');
                    $table->index(['target_user_id', 'created_at'], 'idx_mobal_target_created');
                });
            }

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_membership_offboarding_audit_logs_no_update
                BEFORE UPDATE ON membership_offboarding_audit_logs
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Append-only audit log');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_membership_offboarding_audit_logs_no_delete
                BEFORE DELETE ON membership_offboarding_audit_logs
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Append-only audit log');
                END;
            SQL);
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending() && $schema->hasTable('membership_offboarding_audit_logs')) {
                $count = (int) $connection->table('membership_offboarding_audit_logs')->count();
                if ($count > 0) {
                    throw new RuntimeException(
                        "Rollback blocked for [2026_12_14_000002_create_membership_offboarding_audit_tables]: table [membership_offboarding_audit_logs] contains {$count} immutable audit record(s)."
                    );
                }
            }

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_membership_offboarding_audit_logs_no_update');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_membership_offboarding_audit_logs_no_delete');
            $schema->dropIfExists('membership_offboarding_audit_logs');
        }, $this->getConnection());
    }
};
