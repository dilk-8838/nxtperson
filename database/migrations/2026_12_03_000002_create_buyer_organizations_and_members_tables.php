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

            $schema->create('buyer_organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('slug', 100)->unique();
            $table->string('registration_number', 100)->nullable()->unique();
            $table->string('gst_number', 15)->nullable()->unique();
            $table->string('pan_number', 20)->nullable();
            $table->string('buyer_type', 50)->default('processor'); // processor, exporter, wholesaler, retail_chain, institutional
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

        $schema->create('buyer_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_organization_id')->constrained('buyer_organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role_in_org', 40)->default('staff'); // owner, admin, manager, procurement_officer, finance_approver, staff
            $table->string('status', 20)->default('active')->index(); // active, inactive, suspended
            $table->boolean('is_primary_contact')->default(false);
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();

            $table->unique(['buyer_organization_id', 'user_id']);
        });

        $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_prevent_last_buyer_admin_update
                BEFORE UPDATE ON buyer_members
                FOR EACH ROW
                WHEN OLD.role_in_org IN ('owner', 'admin')
                 AND OLD.status = 'active'
                 AND (
                     NEW.status != 'active'
                     OR NEW.role_in_org NOT IN ('owner', 'admin')
                     OR NEW.buyer_organization_id != OLD.buyer_organization_id
                 )
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot deactivate, demote, or reassign the last active owner/admin of buyer organization.')
                    WHERE (
                        SELECT COUNT(*) FROM buyer_members
                        WHERE buyer_organization_id = OLD.buyer_organization_id
                          AND role_in_org IN ('owner', 'admin')
                          AND status = 'active'
                          AND id != OLD.id
                    ) = 0;
                END;

                CREATE TRIGGER trg_prevent_last_buyer_admin_delete
                BEFORE DELETE ON buyer_members
                FOR EACH ROW
                WHEN OLD.role_in_org IN ('owner', 'admin')
                 AND OLD.status = 'active'
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Cannot delete the last active owner/admin of buyer organization.')
                    WHERE (
                        SELECT COUNT(*) FROM buyer_members
                        WHERE buyer_organization_id = OLD.buyer_organization_id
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

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_last_buyer_admin_delete;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_last_buyer_admin_update;');

            $schema->dropIfExists('buyer_members');
            $schema->dropIfExists('buyer_organizations');
        }, $this->getConnection());
    }
};
