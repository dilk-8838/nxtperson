<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * GST invoice series (CGST Rule 46(b)). Two sellers may both have invoice 00001, so a number is unique per seller.
     * Invoices issued before this keep their number and have no seller key.
     */
    public function up(): void
    {
        Schema::create('invoice_sequences', function (Blueprint $table): void {
            $table->string('seller_key', 40);
            $table->string('financial_year', 5);
            $table->unsignedInteger('last_number')->default(0);
            $table->primary(['seller_key', 'financial_year']);
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('seller_key', 40)->nullable();
            $table->dropUnique(['invoice_number']);
            $table->index('invoice_number');
            $table->unique(['seller_key', 'invoice_number']);
        });
    }

    public function down(): void
    {
        if (DB::table('invoices')->whereNotNull('seller_key')->exists()) {
            throw new RuntimeException('Rollback blocked: invoices have been issued in the GST series.');
        }

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique(['seller_key', 'invoice_number']);
            $table->dropIndex(['invoice_number']);
            $table->unique('invoice_number');
            $table->dropColumn('seller_key');
        });
        Schema::dropIfExists('invoice_sequences');
    }
};
