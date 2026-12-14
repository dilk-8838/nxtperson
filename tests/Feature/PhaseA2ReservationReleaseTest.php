<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\ProduceInventoryService;
use App\Services\PurchaseOrderLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PhaseA2ReservationReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected function createMarketplaceLot(float $qty = 500.0): array
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton-a2', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $admin = User::factory()->create(['role' => 'admin', 'district' => 'Gandhinagar']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-A2-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => $qty,
            'unit' => 'kg',
            'quantity_in_kg' => $qty,
            'confirmed_quantity_kg' => $qty,
            'available_quantity_kg' => $qty,
            'reserved_quantity_kg' => 0,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 65,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        return compact('farmer', 'buyer', 'admin', 'lot');
    }

    public function test_marketplace_reservation_rejection_and_subsequent_reservation_cancellation_releases_stock_once(): void
    {
        $ctx = $this->createMarketplaceLot(500);

        $this->actingAs($ctx['buyer'])
            ->post(route('buyer.lot.reserve', $ctx['lot']->id), ['quantity_kg' => 200])
            ->assertRedirect();

        $res = ProduceReservation::firstOrFail();
        $po = PurchaseOrder::where('produce_reservation_id', $res->id)->firstOrFail();
        $this->assertSame(PurchaseOrder::STATUS_PENDING_CONFIRMATION, $po->status);
        $this->assertEquals(300.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
        $this->assertEquals(200.0, (float) $ctx['lot']->fresh()->reserved_quantity_kg);

        // Seller rejects PO -> stock released once AND reservation synced to cancelled
        $this->actingAs($ctx['farmer'])
            ->post(route('orders.reject', $po->id), ['rejection_reason' => 'Quality mismatch'])
            ->assertRedirect();

        $this->assertSame(PurchaseOrder::STATUS_REJECTED, $po->fresh()->status);
        $this->assertSame('cancelled', $res->fresh()->status);
        $this->assertEquals(500.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
        $this->assertEquals(0.0, (float) $ctx['lot']->fresh()->reserved_quantity_kg);

        // Repeated PO termination rejected cleanly without releasing stock
        try {
            app(PurchaseOrderLifecycleService::class)->rejectOrder($po->fresh(), $ctx['farmer'], 'Second reject');
            $this->fail('Expected ValidationException on repeated rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        // Subsequent admin reservation cancel -> idempotent, never inflates available_quantity_kg above 500
        $this->actingAs($ctx['admin'])
            ->post(route('admin.produce.reservations.status', $res->id), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertEquals(500.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
        $this->assertEquals(0.0, (float) $ctx['lot']->fresh()->reserved_quantity_kg);
    }

    public function test_marketplace_reservation_sla_expiry_and_repeated_cancellation_never_double_release(): void
    {
        $ctx = $this->createMarketplaceLot(400);

        $this->actingAs($ctx['buyer'])
            ->post(route('buyer.lot.reserve', $ctx['lot']->id), ['quantity_kg' => 150])
            ->assertRedirect();

        $res = ProduceReservation::firstOrFail();
        $po = PurchaseOrder::where('produce_reservation_id', $res->id)->firstOrFail();
        $po->update(['expires_at' => now()->subMinute()]);

        $this->artisan('orders:process-sla')->assertExitCode(0);
        $this->artisan('orders:process-sla')->assertExitCode(0);

        $this->assertSame(PurchaseOrder::STATUS_EXPIRED, $po->fresh()->status);
        $this->assertSame('cancelled', $res->fresh()->status);
        $this->assertEquals(400.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
        $this->assertEquals(0.0, (float) $ctx['lot']->fresh()->reserved_quantity_kg);

        // Repeated direct service transition calls remain idempotent
        app(ProduceInventoryService::class)->transitionReservationStatus($res->fresh(), 'cancelled');
        app(ProduceInventoryService::class)->transitionReservationStatus($res->fresh(), 'cancelled');

        $this->assertEquals(400.0, (float) $ctx['lot']->fresh()->available_quantity_kg);
        $this->assertEquals(0.0, (float) $ctx['lot']->fresh()->reserved_quantity_kg);
    }

    public function test_admin_reservation_cancellation_cancels_linked_po_and_cannot_double_release_or_reactivate(): void
    {
        $ctx = $this->createMarketplaceLot(300);

        $this->actingAs($ctx['buyer'])
            ->post(route('buyer.lot.reserve', $ctx['lot']->id), ['quantity_kg' => 100])
            ->assertRedirect();

        $res = ProduceReservation::firstOrFail();
        $po = PurchaseOrder::where('produce_reservation_id', $res->id)->firstOrFail();

        // Admin cancels reservation -> releases 100 once AND cancels linked PO
        $this->actingAs($ctx['admin'])
            ->post(route('admin.produce.reservations.status', $res->id), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame('cancelled', $res->fresh()->status);
        $this->assertSame(PurchaseOrder::STATUS_CANCELLED, $po->fresh()->status);
        $this->assertEquals(300.0, (float) $ctx['lot']->fresh()->available_quantity_kg);

        // Attempting to reactivate cancelled reservation fails
        try {
            app(ProduceInventoryService::class)->transitionReservationStatus($res->fresh(), 'confirmed');
            $this->fail('Expected ValidationException when reactivating cancelled reservation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }
}
