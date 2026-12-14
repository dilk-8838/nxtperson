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

            $schema->create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('logistics_organization_id')->nullable()->constrained('logistics_organizations')->nullOnDelete();
            $table->string('transporter_name');
            $table->string('vehicle_number', 40);
            $table->string('driver_name', 120);
            $table->string('driver_phone', 30);
            $table->string('eway_bill_number', 80)->nullable();
            $table->string('lr_number', 80)->nullable();
            $table->timestamp('scheduled_receipt_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('status', 30)->default('dispatched')->index(); // draft, dispatch_authorized, dispatched, in_transit, arrived_at_gate, delivered, cancelled
            $table->foreignId('dispatch_authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_evidence_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $schema->create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->string('item_description');
            $table->decimal('dispatched_quantity', 12, 2);
            $table->string('unit', 30)->default('kg');
            $table->decimal('canonical_weight_kg', 14, 4);
            $table->timestamps();
        });
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();
            $schema->dropIfExists('shipment_items');
            $schema->dropIfExists('shipments');
        }, $this->getConnection());
    }
};
