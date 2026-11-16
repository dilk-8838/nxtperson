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
        // 1. Krishi Charcha Community Posts
        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('crop_slug')->nullable()->index();
            $table->string('category')->default('general')->index(); // pest_disease, crop_care, fertilizer, irrigation, market, general
            $table->string('title')->nullable();
            $table->text('content');
            $table->string('language', 10)->default('gu');
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->string('status', 20)->default('published')->index(); // published, flagged, hidden
            $table->timestamps();
        });

        // 2. Krishi Charcha Community Post Images
        Schema::create('community_post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->timestamps();
        });

        // 3. Krishi Charcha Community Comments
        Schema::create('community_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_expert_response')->default(false);
            $table->string('expert_title')->nullable(); // e.g. 'NxtPerson Agri Expert'
            $table->timestamps();
        });

        // 4. Krishi Charcha Community Likes
        Schema::create('community_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['post_id', 'user_id']);
        });

        // 5. Krishi Charcha Community Reports
        Schema::create('community_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason');
            $table->string('status', 20)->default('pending'); // pending, reviewed, dismissed
            $table->timestamps();
        });

        // 6. Educational Crop Videos
        Schema::create('crop_videos', function (Blueprint $table) {
            $table->id();
            $table->string('crop_slug')->index();
            $table->string('title_en');
            $table->string('title_hi');
            $table->string('title_gu');
            $table->text('description_en')->nullable();
            $table->text('description_hi')->nullable();
            $table->text('description_gu')->nullable();
            $table->string('video_url');
            $table->string('duration')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('source')->default('NxtPerson Agri Agronomy');
            $table->timestamps();
        });

        // 7. Agronomic Guides for Crops
        Schema::create('crop_guides', function (Blueprint $table) {
            $table->id();
            $table->string('crop_slug')->unique()->index();
            $table->text('soil_en')->nullable();
            $table->text('soil_hi')->nullable();
            $table->text('soil_gu')->nullable();
            $table->text('climate_en')->nullable();
            $table->text('climate_hi')->nullable();
            $table->text('climate_gu')->nullable();
            $table->text('sowing_en')->nullable();
            $table->text('sowing_hi')->nullable();
            $table->text('sowing_gu')->nullable();
            $table->text('irrigation_en')->nullable();
            $table->text('irrigation_hi')->nullable();
            $table->text('irrigation_gu')->nullable();
            $table->text('fertilizer_en')->nullable();
            $table->text('fertilizer_hi')->nullable();
            $table->text('fertilizer_gu')->nullable();
            $table->text('pests_en')->nullable();
            $table->text('pests_hi')->nullable();
            $table->text('pests_gu')->nullable();
            $table->text('diseases_en')->nullable();
            $table->text('diseases_hi')->nullable();
            $table->text('diseases_gu')->nullable();
            $table->text('harvesting_en')->nullable();
            $table->text('harvesting_hi')->nullable();
            $table->text('harvesting_gu')->nullable();
            $table->text('storage_en')->nullable();
            $table->text('storage_hi')->nullable();
            $table->text('storage_gu')->nullable();
            $table->timestamps();
        });

        // 8. Farmer Cart Items for Agri Shop
        Schema::create('farmer_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farmer_cart_items');
        Schema::dropIfExists('crop_guides');
        Schema::dropIfExists('crop_videos');
        Schema::dropIfExists('community_reports');
        Schema::dropIfExists('community_likes');
        Schema::dropIfExists('community_comments');
        Schema::dropIfExists('community_post_images');
        Schema::dropIfExists('community_posts');
    }
};
