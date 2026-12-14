<?php

use App\Support\SqliteMigrationSafety;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (): void {
            Schema::table('invoice_adjustments', function (Blueprint $table) {
            $table->string('evidence_path')->nullable()->after('reason');
            $table->string('issuer_side', 20)->nullable()->after('issued_by');
            $table->foreignId('approved_by')->nullable()->after('issuer_side')->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->foreignId('rejected_by')->nullable()->after('approved_at')->constrained('users')->restrictOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            $table->text('rejection_reason')->nullable()->after('rejected_at');
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('commercial_payment_id')->constrained('commercial_payments')->restrictOnDelete();
            $table->string('transaction_type', 20); // refund, reversal
            $table->bigInteger('amount_paise');
            $table->text('reason');
            $table->string('evidence_path')->nullable();
            $table->string('status', 30)->default('pending_approval')->index(); // pending_approval, approved, rejected, executed
            $table->string('approval_tier', 20)->default('ordinary'); // ordinary, high_value
            $table->foreignId('initiated_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('executed_payment_id')->nullable()->constrained('commercial_payments')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('disputes', function (Blueprint $table) {
            $table->bigInteger('proposed_amount_paise')->nullable()->after('claimed_amount_paise');
            $table->foreignId('proposed_by')->nullable()->after('proposed_amount_paise')->constrained('users')->restrictOnDelete();
            $table->string('proposed_side', 20)->nullable()->after('proposed_by');
            $table->foreignId('buyer_consented_by')->nullable()->after('proposed_side')->constrained('users')->restrictOnDelete();
            $table->timestamp('buyer_consented_at')->nullable()->after('buyer_consented_by');
            $table->foreignId('seller_consented_by')->nullable()->after('buyer_consented_at')->constrained('users')->restrictOnDelete();
            $table->timestamp('seller_consented_at')->nullable()->after('seller_consented_by');
            $table->foreignId('applied_adjustment_id')->nullable()->after('resolved_at')->constrained('invoice_adjustments')->nullOnDelete();
            $table->foreignId('applied_refund_id')->nullable()->after('applied_adjustment_id')->constrained('commercial_payments')->nullOnDelete();
        });
        });
    }

    public function down(): void
    {
        SqliteMigrationSafety::runAtomicRebuild(function (Connection $connection): void {
            if (! $connection->pretending()) {
                $migrationName = '2026_12_07_171500_add_phase21_workflow_columns_to_finance_and_disputes';
                $refundCount = (int) $connection->table('refund_requests')->count();
                if ($refundCount > 0) {
                    throw new RuntimeException(
                        "Rollback blocked for [{$migrationName}]: table [refund_requests] contains {$refundCount} protected record(s). Dropping workflow history violates retention policy; use an authorized forward correction or verified backup restoration."
                    );
                }

                foreach (['evidence_path', 'issuer_side', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason'] as $col) {
                    $cnt = (int) $connection->table('invoice_adjustments')->whereNotNull($col)->count();
                    if ($cnt > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: column [invoice_adjustments.{$col}] contains {$cnt} populated workflow value(s). Dropping workflow history violates retention policy; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }

                foreach (['proposed_amount_paise', 'proposed_by', 'proposed_side', 'buyer_consented_by', 'buyer_consented_at', 'seller_consented_by', 'seller_consented_at', 'applied_adjustment_id', 'applied_refund_id'] as $col) {
                    $cnt = (int) $connection->table('disputes')->whereNotNull($col)->count();
                    if ($cnt > 0) {
                        throw new RuntimeException(
                            "Rollback blocked for [{$migrationName}]: column [disputes.{$col}] contains {$cnt} populated workflow value(s). Dropping workflow history violates retention policy; use an authorized forward correction or verified backup restoration."
                        );
                    }
                }
            }

            Schema::table('disputes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('applied_refund_id');
            $table->dropConstrainedForeignId('applied_adjustment_id');
            $table->dropConstrainedForeignId('seller_consented_by');
            $table->dropColumn('seller_consented_at');
            $table->dropConstrainedForeignId('buyer_consented_by');
            $table->dropColumn('buyer_consented_at');
            $table->dropConstrainedForeignId('proposed_by');
            $table->dropColumn(['proposed_amount_paise', 'proposed_side']);
        });

        Schema::dropIfExists('refund_requests');

        Schema::table('invoice_adjustments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['evidence_path', 'issuer_side', 'approved_at', 'rejected_at', 'rejection_reason']);
        });
        });
    }
};
