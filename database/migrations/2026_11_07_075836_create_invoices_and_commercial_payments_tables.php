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
        // 1. Invoices Table
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('seller_type', 30)->default('farmer'); // 'farmer', 'supplier', 'fpo'
            $table->foreignId('supplier_organization_id')->nullable()->constrained('supplier_organizations')->nullOnDelete();
            $table->foreignId('fpo_organization_id')->nullable()->constrained('fpo_organizations')->nullOnDelete();
            $table->string('item_description');
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 30)->default('kg');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_rate_percent', 5, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('additional_charges', 10, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('issued')->index(); // 'issued', 'paid', 'partially_paid', 'cancelled', 'overdue'
            $table->string('payment_status', 30)->default('unpaid')->index(); // 'unpaid', 'payment_pending', 'paid', 'refunded'
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Commercial Payments Table
        Schema::create('commercial_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('payer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 50)->default('bank_transfer_neft'); // 'bank_transfer_neft', 'rtgs', 'escrow_deposit', 'apmc_challan', 'upi_reference', 'cheque', 'offline_cash'
            $table->string('transaction_reference')->nullable()->index(); // UTR / Challan / Bank Ref
            $table->date('payment_date');
            $table->string('proof_document_path')->nullable();
            $table->string('status', 30)->default('pending_verification')->index(); // 'pending_verification', 'verified', 'rejected'
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Buyer-to-Supplier Commercial Enquiries Table
        Schema::create('supplier_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('enquiry_number')->unique();
            $table->foreignId('supplier_organization_id')->constrained('supplier_organizations')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('subject');
            $table->text('message');
            $table->decimal('target_quantity', 12, 2)->nullable();
            $table->string('target_unit', 30)->nullable();
            $table->string('status', 30)->default('open')->index(); // 'open', 'responded', 'closed'
            $table->text('supplier_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_enquiries');
        Schema::dropIfExists('commercial_payments');
        Schema::dropIfExists('invoices');
    }
};
