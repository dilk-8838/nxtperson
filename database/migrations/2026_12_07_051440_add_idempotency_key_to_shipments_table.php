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
            $connection->getSchemaBuilder()->table('shipments', function (Blueprint $table) {
                $table->string('idempotency_key', 120)->nullable()->unique()->after('shipment_number');
            });
        }, $this->getConnection());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->getSchemaBuilder()->table('shipments', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }, $this->getConnection());
    }
};
