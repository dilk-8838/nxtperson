<?php

namespace Tests\Feature;

use App\Models\CommodityQualitySpec;
use App\Models\Crop;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\OrganizationMembershipService;
use App\Services\ProduceInventoryService;
use App\Services\PurchaseOrderLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Batch2ProcurementAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_multi_item_po_freezes_specs_and_conversions_and_requires_seller_acceptance(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $lot1 = ProduceLot::create([
            'lot_number' => 'LOT-WHT-001',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Sharbati',
            'quantity' => 5000,
            'unit' => 'kg',
            'quantity_in_kg' => 5000,
            'available_quantity_kg' => 5000,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $spec = CommodityQualitySpec::create([
            'crop_slug' => 'wheat',
            'commodity_name' => 'Wheat Sharbati',
            'grade_code' => 'GRADE-A',
            'version' => 'v1.0',
            'max_moisture_percent' => 12.00,
            'max_foreign_matter_percent' => 1.50,
            'max_damaged_percent' => 2.00,
            'deduction_rules' => ['moisture_over_12_per_percent' => 1.5],
            'is_active' => true,
            'requires_external_approval' => true,
        ]);

        $orgService = app(OrganizationMembershipService::class);
        $buyerUser = User::factory()->create(['role' => 'buyer']);
        $buyerOrg = $orgService->createBuyerOrganizationWithOwner([
            'name' => 'Gujarat Grain Buyers',
            'contact_email' => 'proc@grain.in',
            'contact_phone' => '9876501111',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyerUser);

        $response = $this->actingAs($buyerUser)->post(route('orders.store'), [
            'buyer_organization_id' => $buyerOrg->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'quality_spec_id' => $spec->id,
            'delivery_address' => 'Silo 1, Sanand',
            'delivery_district' => 'Ahmedabad',
            'advance_percentage' => 25,
            'items' => [
                [
                    'item_type' => 'produce',
                    'produce_lot_id' => $lot1->id,
                    'item_description' => 'Wheat Sharbati Bagged',
                    'ordered_quantity' => 10,
                    'unit' => 'quintal',
                    'unit_price' => 2800,
                ],
            ],
        ]);

        $response->assertRedirect();
        $po = PurchaseOrder::firstOrFail();
        $this->assertSame(PurchaseOrder::STATUS_PENDING_CONFIRMATION, $po->status);
        $this->assertSame('v1.0', $po->quality_spec_snapshot['version']);
        $this->assertSame(100, (int) $po->conversion_rules_snapshot['kg_per_quintal']);
        $this->assertEquals(1000.0, (float) $po->items()->first()->canonical_weight_kg);

        // Buyer cannot confirm their own PO
        $this->actingAs($buyerUser)
            ->post(route('orders.accept', $po->id))
            ->assertStatus(403);

        // Seller accepts PO
        $this->actingAs($farmer)
            ->post(route('orders.accept', $po->id))
            ->assertRedirect(route('orders.show', $po->id));

        $this->assertSame(PurchaseOrder::STATUS_CONFIRMED, $po->fresh()->status);
    }

    public function test_seller_rejection_and_partial_dispatch_cancellation_release_only_undispatched_stock(): void
    {
        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-COT-001',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 1000,
            'unit' => 'kg',
            'quantity_in_kg' => 1000,
            'available_quantity_kg' => 1000,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $lifecycle = app(PurchaseOrderLifecycleService::class);
        $po = $lifecycle->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'delivery_address' => 'Warehouse 1',
            'delivery_district' => 'Ahmedabad',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Cotton Lot',
            'ordered_quantity' => 400,
            'unit' => 'kg',
            'unit_price' => 70,
        ]]);

        $this->assertEquals(600.0, (float) $lot->fresh()->available_quantity_kg);

        // Simulate 150 kg already dispatched on item
        $item = $po->items()->firstOrFail();
        $item->update(['dispatched_quantity' => 150]);
        $po->update(['dispatched_quantity' => 150, 'status' => PurchaseOrder::STATUS_CONFIRMED]);

        // Cancel PO -> only remaining 250 kg should be released
        $lifecycle->cancelOrder($po->fresh(), $buyer, 'Remaining balance cancelled prior to second dispatch.');

        $lot->refresh();
        $this->assertEquals(850.0, (float) $lot->available_quantity_kg);
        $this->assertEquals(150.0, (float) $lot->reserved_quantity_kg);
    }

    public function test_po_sla_command_sends_day6_reminder_and_expires_day7_order(): void
    {
        $crop = Crop::create(['en_name' => 'Groundnut', 'hi_name' => 'मूंगफली', 'gu_name' => 'મગફળી', 'slug' => 'groundnut', 'category' => 'Oilseeds', 'season' => 'Kharif', 'optimal_temp' => '24-32°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Junagadh']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Rajkot']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-GNT-001',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'G-20',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'district' => 'Junagadh',
            'pincode' => '362001',
            'harvest_date' => now()->subDays(5)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $lifecycle = app(PurchaseOrderLifecycleService::class);
        $poReminder = $lifecycle->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'delivery_address' => 'Rajkot Yard',
            'delivery_district' => 'Rajkot',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Groundnut Lot A',
            'ordered_quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 60,
        ]]);
        $poReminder->update(['expires_at' => now()->addHours(12)]);

        $poExpired = $lifecycle->createDirectOrder($buyer, [
            'seller_user_id' => $farmer->id,
            'delivery_address' => 'Rajkot Yard',
            'delivery_district' => 'Rajkot',
        ], [[
            'produce_lot_id' => $lot->id,
            'item_description' => 'Groundnut Lot B',
            'ordered_quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 60,
        ]]);
        $poExpired->update(['expires_at' => now()->subMinute()]);

        $this->artisan('orders:process-sla')->assertExitCode(0);

        $this->assertNotNull($poReminder->fresh()->reminder_sent_at);
        $this->assertSame(PurchaseOrder::STATUS_EXPIRED, $poExpired->fresh()->status);
        // 200 kg released, 100 kg still reserved on reminder PO -> 400 kg available
        $this->assertEquals(400.0, (float) $lot->fresh()->available_quantity_kg);
    }

    public function test_package_unit_requires_declared_net_weight(): void
    {
        $service = app(ProduceInventoryService::class);
        $this->assertEquals(5000.0, $service->toCanonicalKg(5, 'mt'));
        $this->assertEquals(250.0, $service->toCanonicalKg(5, 'bag', 50));

        $this->expectException(ValidationException::class);
        $service->toCanonicalKg(5, 'bag', null);
    }
}
