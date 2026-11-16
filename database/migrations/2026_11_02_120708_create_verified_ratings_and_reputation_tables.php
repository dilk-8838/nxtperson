<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Rating Categories (Standard criteria per entity type)
        Schema::create('rating_categories', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 32)->index(); // farmer, buyer, produce_lot, supplier, product
            $table->string('slug', 64);
            $table->string('name', 128);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['entity_type', 'slug']);
        });

        // 2. Ratings (Verified Core Transaction-linked Reviews)
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();

            // Polymorphic Target (User [Farmer/Buyer], ProduceLot, SupplierOrganization, Product)
            $table->string('target_type', 128)->index();
            $table->unsignedBigInteger('target_id')->index();

            // Polymorphic Completed Transaction (PurchaseOrder, ProduceReservation)
            $table->string('transaction_type', 128)->index();
            $table->unsignedBigInteger('transaction_id')->index();

            $table->unsignedTinyInteger('overall_rating'); // 1 to 5
            $table->text('review_text')->nullable();
            $table->string('status', 32)->default('published')->index(); // pending_moderation, published, disputed, under_review, rejected, resolved
            $table->boolean('is_verified')->default(true);
            $table->json('predefined_reasons')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            // Safeguard against duplicate reviews on the same target and transaction by the same user
            $table->unique(
                ['reviewer_id', 'target_type', 'target_id', 'transaction_type', 'transaction_id'],
                'unique_verified_transaction_rating'
            );
        });

        // 3. Category Breakdown Scores (1-5 per category)
        Schema::create('rating_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('rating_category_id')->constrained('rating_categories')->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 1 to 5
            $table->timestamps();

            $table->unique(['rating_id', 'rating_category_id']);
        });

        // 4. Rating Supporting Evidence (Mandatory for <= 2 stars, optional otherwise)
        Schema::create('rating_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('evidence_type', 32)->default('photo'); // photo, video, inspection_report, delivery_receipt
            $table->string('storage_disk', 32)->default('public');
            $table->string('storage_path');
            $table->string('original_filename');
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('file_size'); // bytes
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 5. Fulfilment Delivery Evidence (Delivery & Handover Inspection)
        Schema::create('delivery_evidences', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_type', 128)->index();
            $table->unsignedBigInteger('transaction_id')->index();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('evidence_category', 64)->default('delivery_condition'); // delivery_condition, damaged_goods, quantity_mismatch, dispatch_condition
            $table->string('storage_disk', 32)->default('public');
            $table->string('storage_path');
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 64)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Right of Reply (Public response by rated party)
        Schema::create('rating_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('responder_id')->constrained('users')->cascadeOnDelete();
            $table->text('response_text');
            $table->timestamps();

            $table->unique('rating_id'); // One official right-of-reply response per review
        });

        // 7. Formal Disputes (Initiated by rated party challenging a review)
        Schema::create('rating_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('initiated_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 128);
            $table->text('description');
            $table->string('status', 32)->default('open')->index(); // open, under_investigation, resolved_reviewer, resolved_seller, closed
            $table->string('counter_evidence_path')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 8. Administrative Moderation Logs (Immutable Audit History)
        Schema::create('rating_moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 64); // approved, rejected, hidden, restored, dispute_resolved
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 9. Community Reports (Flagging suspicious or abusive reviews)
        Schema::create('rating_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 128);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('pending')->index(); // pending, reviewed, dismissed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rating_reports');
        Schema::dropIfExists('rating_moderation_logs');
        Schema::dropIfExists('rating_disputes');
        Schema::dropIfExists('rating_responses');
        Schema::dropIfExists('delivery_evidences');
        Schema::dropIfExists('rating_evidence');
        Schema::dropIfExists('rating_scores');
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('rating_categories');
    }
};
