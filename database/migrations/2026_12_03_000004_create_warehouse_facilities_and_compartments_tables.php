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

            $connection->statement(<<<'SQL'
                CREATE TABLE warehouses (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    code VARCHAR(50) NOT NULL UNIQUE,
                    name VARCHAR(255) NOT NULL,
                    owner_buyer_org_id INTEGER NULL REFERENCES buyer_organizations(id) ON DELETE RESTRICT,
                    owner_logistics_org_id INTEGER NULL REFERENCES logistics_organizations(id) ON DELETE RESTRICT,
                    operator_buyer_org_id INTEGER NULL REFERENCES buyer_organizations(id) ON DELETE RESTRICT,
                    operator_logistics_org_id INTEGER NULL REFERENCES logistics_organizations(id) ON DELETE RESTRICT,
                    address VARCHAR(255) NOT NULL,
                    district VARCHAR(100) NOT NULL,
                    state VARCHAR(100) NOT NULL DEFAULT 'Gujarat',
                    pincode VARCHAR(10) NULL,
                    total_capacity_kg NUMERIC(14, 4) NULL,
                    status VARCHAR(20) NOT NULL DEFAULT 'active',
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    CONSTRAINT chk_warehouse_owner_exclusive CHECK (
                        (CASE WHEN owner_buyer_org_id IS NOT NULL THEN 1 ELSE 0 END +
                         CASE WHEN owner_logistics_org_id IS NOT NULL THEN 1 ELSE 0 END) = 1
                    ),
                    CONSTRAINT chk_warehouse_operator_exclusive CHECK (
                        (CASE WHEN operator_buyer_org_id IS NOT NULL THEN 1 ELSE 0 END +
                         CASE WHEN operator_logistics_org_id IS NOT NULL THEN 1 ELSE 0 END) = 1
                    )
                )
            SQL);

        $schema->create('warehouse_compartments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('warehouse_compartments')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->string('type', 20); // chamber, zone, rack, bin
            $table->boolean('is_quarantine_zone')->default(false)->index();
            $table->decimal('capacity_kg', 14, 4)->nullable();
            $table->string('status', 20)->default('active')->index(); // active, deactivated
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
        });

        $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_verify_compartment_same_warehouse_insert
                BEFORE INSERT ON warehouse_compartments
                FOR EACH ROW
                WHEN NEW.parent_id IS NOT NULL
                 AND (SELECT warehouse_id FROM warehouse_compartments WHERE id = NEW.parent_id) != NEW.warehouse_id
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Parent compartment must belong to the same warehouse.');
                END;

                CREATE TRIGGER trg_verify_compartment_same_warehouse_update
                BEFORE UPDATE ON warehouse_compartments
                FOR EACH ROW
                WHEN NEW.parent_id IS NOT NULL
                 AND (SELECT warehouse_id FROM warehouse_compartments WHERE id = NEW.parent_id) != NEW.warehouse_id
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Parent compartment must belong to the same warehouse.');
                END;
            SQL);

        $schema->create('warehouse_staff_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role_in_facility', 40); // warehouse_manager, weighbridge_clerk, quality_analyst, receiving_clerk, inventory_controller
            $table->string('status', 20)->default('active')->index(); // active, inactive, suspended
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'user_id']);
        });
        }, $this->getConnection());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_verify_compartment_same_warehouse_update;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_verify_compartment_same_warehouse_insert;');

            $schema->dropIfExists('warehouse_staff_memberships');
            $schema->dropIfExists('warehouse_compartments');
            $schema->dropIfExists('warehouses');
        }, $this->getConnection());
    }
};
