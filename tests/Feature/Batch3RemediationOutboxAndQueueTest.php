<?php

namespace Tests\Feature;

use App\Models\GoodsReceiptNote;
use App\Models\GrnLineItem;
use App\Models\Invoice;
use App\Models\OutboxEvent;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\FinancialReconciliationService;
use App\Services\OrganizationMembershipService;
use App\Services\OutboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Batch3RemediationOutboxAndQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_grn_invoice_outbox_enqueues_idempotently_and_distinguishes_queue_from_execution(): void
    {
        // Use database queue connection to prove outbox dispatch != notification persistence until queue:work runs!
        Config::set('queue.default', 'database');

        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'Outbox Agro Buyers',
            'contact_email' => 'outbox@buyer.test',
            'contact_phone' => '9876500333',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-OBX-01',
            'name' => 'Outbox Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'GIDC',
            'district' => 'Rajkot',
        ]);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-OBX-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Cumin Seeds',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 250,
            'subtotal' => 25000,
            'tax_amount' => 0,
            'total_amount' => 25000,
            'delivery_address' => 'Rajkot',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-OBX-001',
            'purchase_order_id' => $po->id,
            'warehouse_id' => $warehouse->id,
            'transporter_name' => 'FastCargo',
            'vehicle_number' => 'GJ-03-ZZ-1111',
            'driver_name' => 'Prem',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_ARRIVED_AT_GATE,
        ]);

        $grn = GoodsReceiptNote::create([
            'grn_number' => 'GRN-OBX-001',
            'purchase_order_id' => $po->id,
            'shipment_id' => $shipment->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $buyer->id,
            'status' => GoodsReceiptNote::STATUS_DRAFT,
            'commercial_status' => GoodsReceiptNote::COMMERCIAL_PENDING,
        ]);
        GrnLineItem::create([
            'goods_receipt_note_id' => $grn->id,
            'item_description' => 'Cumin Seeds',
            'unit' => 'kg',
            'received_quantity' => 100,
            'accepted_quantity' => 100,
            'rejected_quantity' => 0,
            'quarantined_quantity' => 0,
        ]);
        $grn->update([
            'status' => GoodsReceiptNote::STATUS_FINALIZED,
            'finalized_at' => now(),
            'finalized_by' => $buyer->id,
            'commercial_status' => GoodsReceiptNote::COMMERCIAL_ACCEPTED,
            'commercial_accepted_at' => now(),
            'commercial_accepted_by' => $buyer->id,
        ]);

        $finance = app(FinancialReconciliationService::class);
        $inv1 = $finance->generateInvoiceFromGrn($grn, $buyer);
        $inv2 = $finance->generateInvoiceFromGrn($grn, $buyer);

        $this->assertSame($inv1->id, $inv2->id);
        $this->assertSame(1, Invoice::where('goods_receipt_note_id', $grn->id)->count());

        // Stage 1: Outbox created (pending), 0 queued jobs, 0 notifications
        $evt = OutboxEvent::where('deduplication_key', "invoice_issued_grn:{$grn->id}")->firstOrFail();
        $this->assertSame(OutboxEvent::STATUS_PENDING, $evt->status);
        $this->assertSame($po->id, $evt->payload['order_id']);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('notifications')->count());

        // Stage 2: Outbox claimed and queued -> outbox marked dispatched, jobs populated, notifications STILL 0!
        $stats = app(OutboxService::class)->processPending(50);
        $this->assertSame(1, $stats['dispatched']);
        $this->assertSame('dispatched', $evt->fresh()->status);
        $this->assertGreaterThan(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('notifications')->count());

        // Stage 3: Execute queued jobs -> notifications persisted for buyer & seller
        while (DB::table('jobs')->count() > 0) {
            $this->artisan('queue:work', ['--once' => true, '--queue' => 'default'])->assertExitCode(0);
        }

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, $buyer->notifications()->where('data->type', 'invoice_issued')->count());
        $this->assertSame(1, $seller->notifications()->where('data->type', 'invoice_issued')->count());
    }

    public function test_missing_invoice_outbox_failure_retry_backoff_and_admin_recovery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $outbox = app(OutboxService::class);

        // Enqueue an InvoiceIssuedFromGrn pointing at non-existent invoice ID -> triggers failure path
        $evt = $outbox->enqueue(
            'InvoiceIssuedFromGrn',
            'invoice',
            999888,
            ['invoice_id' => 999888, 'order_id' => 1],
            'invoice_issued_grn:missing',
            2
        );

        $firstRun = $outbox->processPending(10);
        $this->assertSame(1, $firstRun['failed']);
        $evt->refresh();
        $this->assertSame(OutboxEvent::STATUS_FAILED, $evt->status);
        $this->assertSame(1, $evt->attempts);

        // Advance past backoff -> attempt 2 marks permanently_failed
        $evt->update(['available_at' => now()->subSecond()]);
        $secondRun = $outbox->processPending(10);
        $this->assertSame(1, $secondRun['permanently_failed']);
        $this->assertSame(OutboxEvent::STATUS_PERMANENTLY_FAILED, $evt->fresh()->status);

        // Admin manually retries via controller route
        $this->actingAs($admin)
            ->post(route('admin.enterprise.outbox.retry', $evt->id))
            ->assertRedirect(route('admin.enterprise.index'));

        $this->assertSame(OutboxEvent::STATUS_PENDING, $evt->fresh()->status);
    }
}
