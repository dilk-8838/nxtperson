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

            $schema->create('corporate_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('enquiry_number', 50)->unique();
            $table->string('type', 40)->index(); // career, contact, business_partnership
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('organization_name')->nullable();
            $table->string('vertical', 60)->nullable();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->string('resume_path')->nullable();
            $table->json('metadata')->nullable();
            $table->string('status', 30)->default('new')->index(); // new, in_review, responded, closed
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        $schema->create('organization_owner_recovery_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 50)->unique();
            $table->string('organization_type', 30)->index(); // buyer, logistics, supplier, fpo
            $table->unsignedBigInteger('organization_id');
            $table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name');
            $table->string('requester_email');
            $table->string('requester_phone', 30)->nullable();
            $table->text('reason');
            $table->string('supporting_document_path')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['organization_type', 'organization_id'], 'idx_org_recovery_target');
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
            $schema->dropIfExists('organization_owner_recovery_requests');
            $schema->dropIfExists('corporate_enquiries');
        }, $this->getConnection());
    }
};
