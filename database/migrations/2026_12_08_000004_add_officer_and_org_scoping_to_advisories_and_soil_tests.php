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

            $schema->table('advisories', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('advisories', 'farmer_id')) {
                    $table->foreignId('farmer_id')->nullable()->after('crop_slug')->constrained('users')->nullOnDelete();
                }
                if (! $schema->hasColumn('advisories', 'assigned_officer_id')) {
                    $table->foreignId('assigned_officer_id')->nullable()->after('assigned_agronomist')->constrained('users')->nullOnDelete();
                }
                if (! $schema->hasColumn('advisories', 'organization_type')) {
                    $table->string('organization_type', 40)->nullable()->after('assigned_officer_id');
                }
                if (! $schema->hasColumn('advisories', 'organization_id')) {
                    $table->unsignedBigInteger('organization_id')->nullable()->after('organization_type');
                }
            });

            $schema->table('soil_test_requests', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('soil_test_requests', 'assigned_officer_id')) {
                    $table->foreignId('assigned_officer_id')->nullable()->after('farmer_id')->constrained('users')->nullOnDelete();
                }
                if (! $schema->hasColumn('soil_test_requests', 'organization_type')) {
                    $table->string('organization_type', 40)->nullable()->after('assigned_officer_id');
                }
                if (! $schema->hasColumn('soil_test_requests', 'organization_id')) {
                    $table->unsignedBigInteger('organization_id')->nullable()->after('organization_type');
                }
            });
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            $schema->table('soil_test_requests', function (Blueprint $table) use ($schema): void {
                if ($schema->hasColumn('soil_test_requests', 'organization_id')) {
                    $table->dropColumn('organization_id');
                }
                if ($schema->hasColumn('soil_test_requests', 'organization_type')) {
                    $table->dropColumn('organization_type');
                }
                if ($schema->hasColumn('soil_test_requests', 'assigned_officer_id')) {
                    $table->dropConstrainedForeignId('assigned_officer_id');
                }
            });

            $schema->table('advisories', function (Blueprint $table) use ($schema): void {
                if ($schema->hasColumn('advisories', 'organization_id')) {
                    $table->dropColumn('organization_id');
                }
                if ($schema->hasColumn('advisories', 'organization_type')) {
                    $table->dropColumn('organization_type');
                }
                if ($schema->hasColumn('advisories', 'assigned_officer_id')) {
                    $table->dropConstrainedForeignId('assigned_officer_id');
                }
                if ($schema->hasColumn('advisories', 'farmer_id')) {
                    $table->dropConstrainedForeignId('farmer_id');
                }
            });
        }, $this->getConnection());
    }
};
