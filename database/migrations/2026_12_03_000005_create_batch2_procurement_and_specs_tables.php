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

            $schema->create('commodity_quality_specs', function (Blueprint $table) {
                $table->id();
                $table->string('crop_slug', 100)->nullable()->index();
                $table->string('commodity_name', 120);
                $table->string('grade_code', 40);
                $table->string('version', 30)->default('v1.0');
                $table->decimal('max_moisture_percent', 5, 2)->nullable();
                $table->decimal('max_foreign_matter_percent', 5, 2)->nullable();
                $table->decimal('max_damaged_percent', 5, 2)->nullable();
                $table->json('deduction_rules')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('requires_external_approval')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['commodity_name', 'grade_code', 'version'], 'uq_quality_spec_version');
            });

            $schema->table('purchase_orders', function (Blueprint $table) {
                $table->foreignId('buyer_organization_id')->nullable()->after('buyer_id')->constrained('buyer_organizations')->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->after('fpo_organization_id')->constrained('warehouses')->nullOnDelete();
                $table->foreignId('quality_spec_id')->nullable()->after('warehouse_id')->constrained('commodity_quality_specs')->nullOnDelete();
                $table->json('quality_spec_snapshot')->nullable()->after('quality_spec_id');
                $table->json('conversion_rules_snapshot')->nullable()->after('quality_spec_snapshot');
                $table->decimal('advance_percentage', 5, 2)->default(0)->after('payment_terms');
                $table->decimal('dispatched_quantity', 12, 2)->default(0)->after('quantity');
                $table->timestamp('seller_accepted_at')->nullable()->after('actual_delivery_date');
                $table->timestamp('seller_rejected_at')->nullable()->after('seller_accepted_at');
                $table->text('seller_rejection_reason')->nullable()->after('seller_rejected_at');
                $table->timestamp('expires_at')->nullable()->after('seller_rejection_reason');
                $table->timestamp('reminder_sent_at')->nullable()->after('expires_at');
            });

            $schema->create('purchase_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->string('item_type', 30)->default('produce'); // produce, supplier_product, collective_produce
                $table->foreignId('produce_lot_id')->nullable()->constrained('produce_lots')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('fpo_collective_listing_id')->nullable()->constrained('fpo_collective_listings')->nullOnDelete();
                $table->string('item_description');
                $table->decimal('ordered_quantity', 12, 2);
                $table->decimal('dispatched_quantity', 12, 2)->default(0);
                $table->decimal('accepted_quantity', 12, 2)->default(0);
                $table->string('unit', 30)->default('kg');
                $table->decimal('canonical_weight_kg', 14, 4);
                $table->decimal('declared_net_weight_per_unit_kg', 10, 4)->nullable();
                $table->decimal('unit_price', 12, 2);
                $table->decimal('line_total', 14, 2);
                $table->timestamps();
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

            $schema->dropIfExists('purchase_order_items');

            $schema->table('purchase_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('quality_spec_id');
                $table->dropConstrainedForeignId('warehouse_id');
                $table->dropConstrainedForeignId('buyer_organization_id');
                $table->dropColumn([
                    'quality_spec_snapshot',
                    'conversion_rules_snapshot',
                    'advance_percentage',
                    'dispatched_quantity',
                    'seller_accepted_at',
                    'seller_rejected_at',
                    'seller_rejection_reason',
                    'expires_at',
                    'reminder_sent_at',
                ]);
            });

            $schema->dropIfExists('commodity_quality_specs');
        }, $this->getConnection());
    }
};
