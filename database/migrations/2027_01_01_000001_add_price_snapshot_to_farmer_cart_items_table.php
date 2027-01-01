<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add nullable authoritative price snapshot columns to farmer_cart_items (OD-FIN-003).
     * Nullable so legacy cart rows remain intact and explicitly trigger checkout reconfirmation.
     */
    public function up(): void
    {
        Schema::table('farmer_cart_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('farmer_cart_items', 'unit_price_snapshot_paise')) {
                $table->unsignedBigInteger('unit_price_snapshot_paise')->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('farmer_cart_items', 'price_snapshotted_at')) {
                $table->timestamp('price_snapshotted_at')->nullable()->after('unit_price_snapshot_paise');
            }
        });
    }

    /**
     * Reverse the additive snapshot columns safely.
     */
    public function down(): void
    {
        Schema::table('farmer_cart_items', function (Blueprint $table): void {
            $drop = [];
            if (Schema::hasColumn('farmer_cart_items', 'price_snapshotted_at')) {
                $drop[] = 'price_snapshotted_at';
            }
            if (Schema::hasColumn('farmer_cart_items', 'unit_price_snapshot_paise')) {
                $drop[] = 'unit_price_snapshot_paise';
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
