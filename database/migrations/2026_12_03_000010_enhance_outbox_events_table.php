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
            $connection->getSchemaBuilder()->table('outbox_events', function (Blueprint $table) {
                $table->string('deduplication_key', 150)->nullable()->unique()->after('id');
                $table->unsignedInteger('max_attempts')->default(5)->after('attempts');
                $table->timestamp('locked_at')->nullable()->after('available_at');
                $table->timestamp('dispatched_at')->nullable()->after('locked_at');
            });
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $connection->getSchemaBuilder()->table('outbox_events', function (Blueprint $table) {
                $table->dropUnique(['deduplication_key']);
                $table->dropColumn(['deduplication_key', 'max_attempts', 'locked_at', 'dispatched_at']);
            });
        }, $this->getConnection());
    }
};
