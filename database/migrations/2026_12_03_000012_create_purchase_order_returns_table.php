<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 50)->unique();
            $table->string('idempotency_key', 120)->unique();
            $table->string('receipt_idempotency_key', 120)->nullable()->unique();
            $table->string('release_idempotency_key', 120)->nullable()->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->foreignId('shipment_id')->constrained('shipments')->restrictOnDelete();
            $table->foreignId('goods_receipt_note_id')->constrained('goods_receipt_notes')->restrictOnDelete();
            $table->foreignId('produce_lot_id')->nullable()->constrained('produce_lots')->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('quarantine_compartment_id')->nullable()->constrained('warehouse_compartments')->nullOnDelete();
            $table->foreignId('storage_compartment_id')->nullable()->constrained('warehouse_compartments')->nullOnDelete();
            $table->string('item_description', 255);
            $table->string('assigned_grade', 40)->nullable();
            $table->string('unit', 30)->default('kg');
            $table->string('custody_owner_type', 40);
            $table->unsignedBigInteger('custody_owner_id')->nullable();
            $table->decimal('returned_quantity', 12, 2);
            $table->decimal('accepted_quantity', 12, 2)->default(0);
            $table->decimal('rejected_quantity', 12, 2)->default(0);
            $table->string('status', 40)->default('authorized');
            $table->text('return_reason');
            $table->text('inspection_notes')->nullable();
            $table->boolean('posted_to_ledger')->default(false);
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['purchase_order_id', 'status'], 'idx_po_returns_po_status');
            $table->index(['goods_receipt_note_id', 'status'], 'idx_po_returns_grn_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_returns');
    }
};
