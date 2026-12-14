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

            $schema->table('supplier_members', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('supplier_members', 'status')) {
                    $table->string('status', 20)->default('active')->index();
                }
                if (! $schema->hasColumn('supplier_members', 'deactivated_at')) {
                    $table->timestamp('deactivated_at')->nullable();
                }
                $table->dropForeign(['supplier_organization_id']);
                $table->dropForeign(['user_id']);
                $table->foreign('supplier_organization_id')->references('id')->on('supplier_organizations')->restrictOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            });

            $schema->table('fpo_members', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('fpo_members', 'status')) {
                    $table->string('status', 20)->default('active')->index();
                }
                if (! $schema->hasColumn('fpo_members', 'deactivated_at')) {
                    $table->timestamp('deactivated_at')->nullable();
                }
                $table->dropForeign(['fpo_organization_id']);
                $table->dropForeign(['user_id']);
                $table->foreign('fpo_organization_id')->references('id')->on('fpo_organizations')->restrictOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            });
        }, $this->getConnection());
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            $schema = $connection->getSchemaBuilder();

            if (! $connection->pretending()) {
                $migrationName = '2026_12_14_000001_add_lifecycle_status_to_supplier_and_fpo_members';

                if ($schema->hasTable('supplier_members') && $schema->hasColumn('supplier_members', 'status')) {
                    $inactiveSuppliers = (int) $connection->table('supplier_members')
                        ->where('status', '!=', 'active')
                        ->orWhereNotNull('deactivated_at')
                        ->count();
                    if ($inactiveSuppliers > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [supplier_members] contains {$inactiveSuppliers} deactivated/suspended membership record(s). Dropping lifecycle status would erase revocation state and restore revoked access."
                        );
                    }
                }

                if ($schema->hasTable('fpo_members') && $schema->hasColumn('fpo_members', 'status')) {
                    $inactiveFpos = (int) $connection->table('fpo_members')
                        ->where('status', '!=', 'active')
                        ->orWhereNotNull('deactivated_at')
                        ->count();
                    if ($inactiveFpos > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: table [fpo_members] contains {$inactiveFpos} deactivated/suspended membership record(s). Dropping lifecycle status would erase revocation state and restore revoked access."
                        );
                    }
                }
            }

            $schema->table('supplier_members', function (Blueprint $table) use ($schema): void {
                if ($schema->hasColumn('supplier_members', 'status')) {
                    $table->dropIndex(['status']);
                    $table->dropColumn('status');
                }
                if ($schema->hasColumn('supplier_members', 'deactivated_at')) {
                    $table->dropColumn('deactivated_at');
                }
                $table->dropForeign(['supplier_organization_id']);
                $table->dropForeign(['user_id']);
                $table->foreign('supplier_organization_id')->references('id')->on('supplier_organizations')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });

            $schema->table('fpo_members', function (Blueprint $table) use ($schema): void {
                if ($schema->hasColumn('fpo_members', 'status')) {
                    $table->dropIndex(['status']);
                    $table->dropColumn('status');
                }
                if ($schema->hasColumn('fpo_members', 'deactivated_at')) {
                    $table->dropColumn('deactivated_at');
                }
                $table->dropForeign(['fpo_organization_id']);
                $table->dropForeign(['user_id']);
                $table->foreign('fpo_organization_id')->references('id')->on('fpo_organizations')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }, $this->getConnection());
    }
};
