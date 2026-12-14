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

            $schema->create('inventory_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 50)->index();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('account_type', 50)->index();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('compartment_id')->nullable()->constrained('warehouse_compartments')->restrictOnDelete();
            $table->foreignId('produce_lot_id')->nullable()->constrained('produce_lots')->restrictOnDelete();
            $table->string('commodity_name', 120);
            $table->string('assigned_grade', 40)->nullable();
            $table->string('canonical_unit', 20)->default('kg');
            $table->string('custody_owner_type', 30); // buyer_org, logistics_org, user, system
            $table->unsignedBigInteger('custody_owner_id')->nullable();
            $table->string('entry_type', 10); // debit, credit
            $table->bigInteger('quantity_micro_units'); // 1.0000 unit = 10,000 micro-units
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('reversal_of_entry_id')->nullable()->constrained('inventory_ledger_entries')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['warehouse_id', 'compartment_id', 'produce_lot_id'], 'idx_ledger_wh_comp_lot');
        });

        $connection->unprepared(<<<'SQL'
                CREATE TRIGGER trg_prevent_ledger_update
                BEFORE UPDATE ON inventory_ledger_entries
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Inventory ledger entries are strictly append-only and immutable.');
                END;

                CREATE TRIGGER trg_prevent_ledger_delete
                BEFORE DELETE ON inventory_ledger_entries
                BEGIN
                    SELECT RAISE(ABORT, 'Integrity Error: Inventory ledger entries cannot be deleted.');
                END;
            SQL);

        $schema->create('inventory_lot_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('compartment_id')->constrained('warehouse_compartments')->restrictOnDelete();
            $table->foreignId('produce_lot_id')->nullable()->constrained('produce_lots')->restrictOnDelete();
            $table->string('commodity_name', 120);
            $table->string('assigned_grade', 40)->nullable();
            $table->string('canonical_unit', 20)->default('kg');
            $table->string('custody_owner_type', 30);
            $table->unsignedBigInteger('custody_owner_id')->nullable();
            $table->bigInteger('balance_micro_units')->default(0);
            $table->boolean('is_quarantined')->default(false);
            $table->timestamps();

            $table->unique([
                'warehouse_id',
                'compartment_id',
                'produce_lot_id',
                'commodity_name',
                'canonical_unit',
                'custody_owner_type',
                'custody_owner_id',
            ], 'uq_lot_balance_dim');
        });

        $schema->create('unit_conversion_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('conversion_number', 50)->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('compartment_id')->constrained('warehouse_compartments')->restrictOnDelete();
            $table->foreignId('source_lot_id')->nullable()->constrained('produce_lots')->restrictOnDelete();
            $table->bigInteger('source_quantity_micro_units');
            $table->string('source_unit', 20);
            $table->bigInteger('destination_quantity_micro_units');
            $table->string('destination_unit', 20);
            $table->decimal('conversion_ratio', 14, 6);
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending()) {
                $migrationName = '2026_12_03_000008_create_inventory_ledger_tables';
                foreach (['unit_conversion_transactions', 'inventory_lot_balances', 'inventory_ledger_entries'] as $table) {
                    if ($schema->hasTable($table)) {
                        $cnt = (int) $connection->table($table)->count();
                        if ($cnt > 0) {
                            throw new RuntimeException(
                                "Rollback blocked for [{$migrationName}]: table [{$table}] contains {$cnt} protected inventory record(s). Dropping ledger/balance history is unsafe; use an authorized forward correction or verified backup restoration."
                            );
                        }
                    }
                }
            }

            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_ledger_delete;');
            $connection->unprepared('DROP TRIGGER IF EXISTS trg_prevent_ledger_update;');

            $schema->dropIfExists('unit_conversion_transactions');
            $schema->dropIfExists('inventory_lot_balances');
            $schema->dropIfExists('inventory_ledger_entries');
        }, $this->getConnection());
    }
};
