<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('distributors')) {
            Schema::table('distributors', function (Blueprint $table): void {
                if (! Schema::hasColumn('distributors', 'state')) {
                    $table->string('state')->nullable()->default('Gujarat')->after('district');
                }
                if (! Schema::hasColumn('distributors', 'city')) {
                    $table->string('city')->nullable()->after('taluka');
                }
                if (! Schema::hasColumn('distributors', 'source_type')) {
                    $table->string('source_type', 32)->default('internal')->index()->after('is_verified');
                }
                if (! Schema::hasColumn('distributors', 'verification_status')) {
                    $table->string('verification_status', 32)->default('public')->index()->after('source_type');
                }
                if (! Schema::hasColumn('distributors', 'contract_reference')) {
                    $table->string('contract_reference', 120)->nullable()->after('verification_status');
                }
                if (! Schema::hasColumn('distributors', 'contract_valid_from')) {
                    $table->date('contract_valid_from')->nullable()->after('contract_reference');
                }
                if (! Schema::hasColumn('distributors', 'contract_valid_until')) {
                    $table->date('contract_valid_until')->nullable()->index()->after('contract_valid_from');
                }
                if (! Schema::hasColumn('distributors', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('contract_valid_until');
                }
                if (! Schema::hasColumn('distributors', 'verified_by')) {
                    $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->restrictOnDelete();
                }
                if (! Schema::hasColumn('distributors', 'suspended_at')) {
                    $table->timestamp('suspended_at')->nullable()->after('verified_by');
                }
                if (! Schema::hasColumn('distributors', 'internal_notes')) {
                    $table->text('internal_notes')->nullable()->after('suspended_at');
                }
                if (! Schema::hasColumn('distributors', 'google_place_id')) {
                    $table->string('google_place_id', 160)->nullable()->index()->after('internal_notes');
                }
                if (! Schema::hasColumn('distributors', 'contact_public')) {
                    $table->boolean('contact_public')->default(true)->after('google_place_id');
                }
            });
        }

        if (! Schema::hasTable('distributor_verification_logs')) {
            Schema::create('distributor_verification_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('distributor_id')->constrained('distributors')->restrictOnDelete();
                $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
                $table->string('action', 32);
                $table->string('previous_status', 32)->nullable();
                $table->string('new_status', 32);
                $table->string('contract_reference', 120)->nullable();
                $table->date('contract_valid_until')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('distributor_verification_logs')) {
            if (\Illuminate\Support\Facades\DB::table('distributor_verification_logs')->count() > 0) {
                throw new RuntimeException('Rollback blocked: distributor_verification_logs contains protected audit records.');
            }
            Schema::dropIfExists('distributor_verification_logs');
        }

        if (Schema::hasTable('distributors')) {
            Schema::table('distributors', function (Blueprint $table): void {
                if (Schema::hasColumn('distributors', 'verified_by')) {
                    $table->dropConstrainedForeignId('verified_by');
                }
                $cols = array_values(array_filter([
                    'state', 'city', 'source_type', 'verification_status',
                    'contract_reference', 'contract_valid_from', 'contract_valid_until',
                    'verified_at', 'suspended_at', 'internal_notes',
                    'google_place_id', 'contact_public',
                ], fn (string $c): bool => Schema::hasColumn('distributors', $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
