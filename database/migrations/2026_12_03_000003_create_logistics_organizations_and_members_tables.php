<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            $schema->create('logistics_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('slug', 100)->unique();
            $table->string('registration_number', 100)->nullable()->unique();
            $table->string('gst_number', 15)->nullable()->unique();
            $table->json('service_types')->nullable(); // warehousing, cold_storage, freight_transport, assaying
            $table->string('contact_email');
            $table->string('contact_phone', 20);
            $table->string('operating_address');
            $table->string('district', 100);
            $table->string('state', 100)->default('Gujarat');
            $table->string('pincode', 10)->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 20)->default('active')->index(); // active, suspended, deactivated
            $table->string('verification_status', 20)->default('pending')->index(); // pending, verified, rejected
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        $schema->create('logistics_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_organization_id')->constrained('logistics_organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role_in_org', 40)->default('staff'); // owner, admin, manager, logistics_coordinator, dispatcher, staff
            $table->string('status', 20)->default('active')->index(); // active, inactive, suspended
            $table->boolean('is_primary_contact')->default(false);
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();

            $table->unique(['logistics_organization_id', 'user_id']);
        });

        $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_prevent_last_logistics_admin_update
                BEFORE UPDATE ON logistics_members
                FOR EACH ROW
                WHEN OLD.role_in_org IN ('owner', 'admin')
                 AND OLD.status = 'active'
                 AND (
                     NEW.status != 'active'
                     OR NEW.role_in_org NOT IN ('owner', 'admin')
                     OR NEW.logistics_organization_id != OLD.logistics_organization_id
                 )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot deactivate, demote, or reassign the last active owner/admin of logistics organization.')
                    WHERE (
                        SELECT COUNT(*) FROM logistics_members
                        WHERE logistics_organization_id = OLD.logistics_organization_id
                          AND role_in_org IN ('owner', 'admin')
                          AND status = 'active'
                          AND id != OLD.id
                    ) = 0;
                END;

                CREATE TRIGGER trg_prevent_last_logistics_admin_delete
                BEFORE DELETE ON logistics_members
                FOR EACH ROW
                WHEN OLD.role_in_org IN ('owner', 'admin')
                 AND OLD.status = 'active'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot delete the last active owner/admin of logistics organization.')
                    WHERE (
                        SELECT COUNT(*) FROM logistics_members
                        WHERE logistics_organization_id = OLD.logistics_organization_id
                          AND role_in_org IN ('owner', 'admin')
                          AND status = 'active'
                          AND id != OLD.id
                    ) = 0;
                END;
            SQL);
        }, $this->getConnection());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_last_logistics_admin_delete;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_last_logistics_admin_update;');

            $schema->dropIfExists('logistics_members');
            $schema->dropIfExists('logistics_organizations');
        }, $this->getConnection());
    }
};
