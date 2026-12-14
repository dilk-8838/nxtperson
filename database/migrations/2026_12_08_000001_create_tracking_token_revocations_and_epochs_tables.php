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

            if (! $schema->hasColumn('advisories', 'tracking_token_generation')) {
                $schema->table('advisories', function (Blueprint $table): void {
                    $table->unsignedInteger('tracking_token_generation')->default(1)->after('is_demonstration');
                });
            }

            if (! $schema->hasColumn('soil_test_requests', 'tracking_token_generation')) {
                $schema->table('soil_test_requests', function (Blueprint $table): void {
                    $table->unsignedInteger('tracking_token_generation')->default(1)->after('status');
                });
            }

            if (! $schema->hasTable('tracking_token_revocations')) {
                $schema->create('tracking_token_revocations', function (Blueprint $table): void {
                    $table->id();
                    $table->string('scope', 30);
                    $table->string('resource_key', 120);
                    $table->unsignedInteger('token_generation')->default(1);
                    $table->string('reason', 500)->nullable();
                    $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
                    $table->timestamp('revoked_at');
                    $table->timestamp('created_at')->nullable();

                    $table->unique(['scope', 'resource_key', 'token_generation'], 'uq_tracking_token_revocation');
                });
            }

            if (! $schema->hasTable('system_security_epochs')) {
                $schema->create('system_security_epochs', function (Blueprint $table): void {
                    $table->id();
                    $table->string('epoch_key', 60)->unique();
                    $table->unsignedInteger('epoch_version')->default(1);
                    $table->string('reason', 500)->nullable();
                    $table->foreignId('rotated_by')->nullable()->constrained('users')->restrictOnDelete();
                    $table->timestamp('rotated_at')->nullable();
                    $table->timestamps();
                });

                $connection->table('system_security_epochs')->insert([
                    'epoch_key' => 'tracking_token',
                    'epoch_version' => 1,
                    'reason' => 'Initial tracking token epoch',
                    'rotated_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_tracking_token_revocations_no_update
                BEFORE UPDATE ON tracking_token_revocations
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Tracking token revocations are append-only.');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_tracking_token_revocations_no_delete
                BEFORE DELETE ON tracking_token_revocations
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Tracking token revocations cannot be deleted.');
                END;
            SQL);
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending()) {
                $migrationName = '2026_12_08_000001_create_tracking_token_revocations_and_epochs_tables';
                if ($schema->hasTable('tracking_token_revocations')) {
                    $revCount = (int) $connection->table('tracking_token_revocations')->count();
                    if ($revCount > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [tracking_token_revocations] contains {$revCount} security revocation record(s). Dropping revocation history is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                if ($schema->hasTable('system_security_epochs')) {
                    $totalEpochs = (int) $connection->table('system_security_epochs')->count();
                    $operationalEpochs = (int) $connection->table('system_security_epochs')
                        ->where(function ($q): void {
                            $q->where('epoch_key', '!=', 'tracking_token')
                                ->orWhere('epoch_version', '!=', 1)
                                ->orWhereNotNull('rotated_by')
                                ->orWhere('reason', '!=', 'Initial tracking token epoch');
                        })
                        ->count();
                    if ($operationalEpochs > 0 || $totalEpochs > 1) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [system_security_epochs] contains operational epoch advancement or non-initialization records. Dropping security epoch history is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                if ($schema->hasColumn('advisories', 'tracking_token_generation')) {
                    $advRotated = (int) $connection->table('advisories')->where('tracking_token_generation', '!=', 1)->count();
                    if ($advRotated > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: column [advisories.tracking_token_generation] contains {$advRotated} rotated token generation record(s). Dropping token state is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                if ($schema->hasColumn('soil_test_requests', 'tracking_token_generation')) {
                    $soilRotated = (int) $connection->table('soil_test_requests')->where('tracking_token_generation', '!=', 1)->count();
                    if ($soilRotated > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: column [soil_test_requests.tracking_token_generation] contains {$soilRotated} rotated token generation record(s). Dropping token state is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }
            }

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_tracking_token_revocations_no_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_tracking_token_revocations_no_delete;');

            $schema->dropIfExists('system_security_epochs');
            $schema->dropIfExists('tracking_token_revocations');

            if ($schema->hasColumn('soil_test_requests', 'tracking_token_generation')) {
                $schema->table('soil_test_requests', function (Blueprint $table): void {
                    $table->dropColumn('tracking_token_generation');
                });
            }

            if ($schema->hasColumn('advisories', 'tracking_token_generation')) {
                $schema->table('advisories', function (Blueprint $table): void {
                    $table->dropColumn('tracking_token_generation');
                });
            }
        }, $this->getConnection());
    }
};
