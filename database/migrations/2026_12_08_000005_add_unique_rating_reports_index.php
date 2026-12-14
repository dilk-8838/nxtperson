<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rating_reports')) {
            $conflicts = DB::table('rating_reports')
                ->select('rating_id', 'reported_by', DB::raw('COUNT(*) as cnt'))
                ->groupBy('rating_id', 'reported_by')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if ($conflicts->isNotEmpty()) {
                $details = $conflicts->map(function (object $row): string {
                    $ids = DB::table('rating_reports')
                        ->where('rating_id', $row->rating_id)
                        ->where('reported_by', $row->reported_by)
                        ->orderBy('id')
                        ->pluck('id')
                        ->implode(',');

                    return "(rating_id={$row->rating_id}, reported_by={$row->reported_by}, ids=[{$ids}])";
                })->implode('; ');

                throw new \RuntimeException(
                    "Precondition failed: duplicate rating_reports (rating_id, reported_by) pairs detected ({$conflicts->count()} group(s)): {$details}. Resolve conflicts manually before creating uq_rating_reports_rating_user."
                );
            }

            Schema::table('rating_reports', function (Blueprint $table): void {
                $table->unique(['rating_id', 'reported_by'], 'uq_rating_reports_rating_user');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rating_reports')) {
            Schema::table('rating_reports', function (Blueprint $table): void {
                $table->dropUnique('uq_rating_reports_rating_user');
            });
        }
    }
};
