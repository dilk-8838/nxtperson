<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One main admin and technical admins, a permanent record of admin actions, and crops managed from the admin portal.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('admin_level', 20)->nullable();
        });
        DB::statement("CREATE UNIQUE INDEX users_single_main_admin ON users (admin_level) WHERE admin_level = 'main'");

        Schema::table('crops', function (Blueprint $table): void {
            $table->string('image_path')->nullable();
            $table->timestamp('price_updated_at')->nullable();
        });

        Schema::create('admin_action_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('details', 700);
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'sqlite') {
            foreach (['update', 'delete'] as $event) {
                DB::statement("CREATE TRIGGER trg_admin_action_logs_no_{$event} BEFORE {$event} ON admin_action_logs BEGIN SELECT RAISE(ABORT, 'admin_action_logs is append-only'); END");
            }
        }
    }

    public function down(): void
    {
        if (DB::table('admin_action_logs')->exists()) {
            throw new RuntimeException('Rollback blocked: [admin_action_logs] holds recorded administrator actions.');
        }

        Schema::drop('admin_action_logs');
        Schema::table('crops', fn (Blueprint $table) => $table->dropColumn(['image_path', 'price_updated_at']));
        DB::statement('DROP INDEX users_single_main_admin');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('admin_level'));
    }
};
