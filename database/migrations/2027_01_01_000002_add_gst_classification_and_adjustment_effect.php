<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['purchase_orders', 'invoices'];

    /**
     * Add GST classification and an explicit increase/decrease effect (OD-FIN-006).
     * All columns are nullable: historical orders, invoices and adjustments stay exactly as recorded.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('hsn_code', 8)->nullable();
            $table->unsignedInteger('gst_rate_bps')->nullable();
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('hsn_code', 8)->nullable();
                $table->unsignedInteger('gst_rate_bps')->nullable();
                $table->string('gst_supply_type', 10)->nullable();
            });
        }

        Schema::table('invoice_adjustments', function (Blueprint $table): void {
            $table->string('effect', 10)->nullable();
        });
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            if (DB::table($name)->whereNotNull('gst_rate_bps')->exists()) {
                throw new RuntimeException("Rollback blocked: [{$name}] holds GST classification on financial records.");
            }
        }
        if (DB::table('invoice_adjustments')->whereNotNull('effect')->exists()) {
            throw new RuntimeException('Rollback blocked: [invoice_adjustments] holds recorded increase/decrease effects.');
        }

        Schema::table('invoice_adjustments', fn (Blueprint $table) => $table->dropColumn('effect'));
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['hsn_code', 'gst_rate_bps', 'gst_supply_type']));
        }
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['hsn_code', 'gst_rate_bps']));
    }
};
