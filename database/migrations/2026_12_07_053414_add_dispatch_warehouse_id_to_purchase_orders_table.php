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
            $connection->getSchemaBuilder()->table('purchase_orders', function (Blueprint $table) {
                $table->foreignId('dispatch_warehouse_id')->nullable()->after('warehouse_id')->constrained('warehouses')->nullOnDelete();
            });
        }, $this->getConnection());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->getSchemaBuilder()->table('purchase_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('dispatch_warehouse_id');
            });
        }, $this->getConnection());
    }
};
