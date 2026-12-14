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
            $connection->getSchemaBuilder()->table('purchase_order_returns', function (Blueprint $table) {
                $table->foreignId('grn_line_item_id')->nullable()->after('goods_receipt_note_id')->constrained('grn_line_items')->restrictOnDelete();
                $table->index(['grn_line_item_id', 'status'], 'idx_po_returns_grn_line_status');
            });
        }, $this->getConnection());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->getSchemaBuilder()->table('purchase_order_returns', function (Blueprint $table) {
                $table->dropIndex('idx_po_returns_grn_line_status');
                $table->dropConstrainedForeignId('grn_line_item_id');
            });
        }, $this->getConnection());
    }
};
