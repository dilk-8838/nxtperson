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
        Schema::table('buyer_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('buyer_profiles', 'document_path')) {
                $table->string('document_path')->nullable()->after('verification_status');
            }
            if (! Schema::hasColumn('buyer_profiles', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('verified_by');
            }
        });

        Schema::table('farmer_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('farmer_profiles', 'document_path')) {
                $table->string('document_path')->nullable()->after('verification_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('farmer_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('farmer_profiles', 'document_path')) {
                $table->dropColumn('document_path');
            }
        });

        Schema::table('buyer_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('buyer_profiles', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('buyer_profiles', 'document_path')) {
                $table->dropColumn('document_path');
            }
        });
    }
};
