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
        Schema::create('soil_test_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique()->index();
            $table->foreignId('farmer_id')->constrained('users')->cascadeOnDelete();
            $table->string('farmer_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('farm_name');
            $table->string('district');
            $table->string('taluka')->nullable();
            $table->string('village')->nullable();
            $table->decimal('area_acres', 8, 2)->default(1.0);
            $table->string('current_crop')->nullable();
            $table->string('testing_package')->default('standard_npk');
            $table->date('preferred_date');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('status')->default('submitted'); // submitted, under_review, scheduled, sample_collection, testing_in_progress, report_available, completed, cancelled
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('sample_collected_at')->nullable();
            $table->dateTime('report_available_at')->nullable();
            $table->string('report_path')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('buyer_meetings', function (Blueprint $table) {
            $table->id();
            $table->string('meeting_number')->unique()->index();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supplier_organization_id')->nullable()->constrained('supplier_organizations')->nullOnDelete();
            $table->string('supplier_name');
            $table->string('title');
            $table->text('agenda')->nullable();
            $table->dateTime('scheduled_at');
            $table->integer('duration_minutes')->default(30);
            $table->string('meeting_type')->default('virtual'); // virtual, in_person, field_visit
            $table->string('meeting_link')->nullable();
            $table->string('location')->nullable();
            $table->string('status')->default('scheduled'); // scheduled, completed, rescheduled, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('land_parcels', function (Blueprint $table) {
            $table->id();
            $table->string('parcel_code')->unique()->index();
            $table->foreignId('farmer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('farm_name');
            $table->string('district');
            $table->string('taluka')->nullable();
            $table->string('village')->nullable();
            $table->decimal('area_acres', 8, 2)->default(1.0);
            $table->string('crop_name');
            $table->string('crop_stage')->nullable();
            $table->string('soil_type')->nullable();
            $table->string('irrigation_type')->nullable();
            $table->decimal('center_latitude', 10, 7);
            $table->decimal('center_longitude', 10, 7);
            $table->json('boundary_geojson')->nullable();
            $table->string('satellite_provider')->default('Sentinel-2');
            $table->date('imagery_date');
            $table->decimal('cloud_coverage_percentage', 5, 2)->default(0.0);
            $table->decimal('ndvi_mean', 4, 3)->nullable();
            $table->decimal('ndwi_mean', 4, 3)->nullable();
            $table->string('health_status')->default('Optimal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('land_parcels');
        Schema::dropIfExists('buyer_meetings');
        Schema::dropIfExists('soil_test_requests');
    }
};
