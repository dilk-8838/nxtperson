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

            $schema->table('produce_reservations', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('produce_reservations', 'accepted_quantity_kg')) {
                    $table->decimal('accepted_quantity_kg', 12, 2)->default(0)->after('quantity_kg');
                }
                if (! $schema->hasColumn('produce_reservations', 'rejected_quantity_kg')) {
                    $table->decimal('rejected_quantity_kg', 12, 2)->default(0)->after('accepted_quantity_kg');
                }
                if (! $schema->hasColumn('produce_reservations', 'quarantined_quantity_kg')) {
                    $table->decimal('quarantined_quantity_kg', 12, 2)->default(0)->after('rejected_quantity_kg');
                }
                if (! $schema->hasColumn('produce_reservations', 'fulfilled_at')) {
                    $table->timestamp('fulfilled_at')->nullable()->after('status');
                }
            });

            if (! $schema->hasTable('produce_reservation_verifications')) {
                $schema->create('produce_reservation_verifications', function (Blueprint $table): void {
                    $table->id();
                    $table->foreignId('produce_reservation_id')->constrained('produce_reservations')->restrictOnDelete();
                    $table->foreignId('delivery_evidence_id')->constrained('delivery_evidences')->restrictOnDelete();
                    $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
                    $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
                    $table->string('idempotency_key', 120)->unique();
                    $table->decimal('accepted_quantity_kg', 12, 2)->default(0);
                    $table->decimal('rejected_quantity_kg', 12, 2)->default(0);
                    $table->decimal('quarantined_quantity_kg', 12, 2)->default(0);
                    $table->string('verification_outcome', 30);
                    $table->text('notes')->nullable();
                    $table->timestamp('verified_at');
                    $table->timestamp('created_at')->nullable();
                });
            }

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_delivery_evidences_no_update
                BEFORE UPDATE ON delivery_evidences
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Delivery evidence records are append-only.');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_delivery_evidences_no_delete
                BEFORE DELETE ON delivery_evidences
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Delivery evidence records cannot be deleted.');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_reservation_verifications_no_update
                BEFORE UPDATE ON produce_reservation_verifications
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Reservation verification records are append-only.');
                END;
            SQL);

            $connection->unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_reservation_verifications_no_delete
                BEFORE DELETE ON produce_reservation_verifications
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Reservation verification records cannot be deleted.');
                END;
            SQL);
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending()) {
                $migrationName = '2026_12_08_000006_add_reservation_evidence_verification_and_fulfillment_tables';
                if ($schema->hasTable('produce_reservation_verifications')) {
                    $verCount = (int) $connection->table('produce_reservation_verifications')->count();
                    if ($verCount > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [produce_reservation_verifications] contains {$verCount} protected verification record(s). Dropping verification history is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                if ($schema->hasColumn('produce_reservations', 'accepted_quantity_kg')) {
                    $populatedRes = (int) $connection->table('produce_reservations')
                        ->where(function ($q): void {
                            $q->where('accepted_quantity_kg', '!=', 0)
                                ->orWhere('rejected_quantity_kg', '!=', 0)
                                ->orWhere('quarantined_quantity_kg', '!=', 0)
                                ->orWhereNotNull('fulfilled_at');
                        })
                        ->count();
                    if ($populatedRes > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [produce_reservations] contains {$populatedRes} verified/fulfilled reservation record(s). Dropping fulfillment columns is unsafe; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }
            }

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_reservation_verifications_no_delete;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_reservation_verifications_no_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_delivery_evidences_no_delete;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_delivery_evidences_no_update;');

            $schema->dropIfExists('produce_reservation_verifications');

            $schema->table('produce_reservations', function (Blueprint $table) use ($schema): void {
                foreach (['fulfilled_at', 'quarantined_quantity_kg', 'rejected_quantity_kg', 'accepted_quantity_kg'] as $col) {
                    if ($schema->hasColumn('produce_reservations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }, $this->getConnection(), verifyPreservedObjects: false);
    }
};
