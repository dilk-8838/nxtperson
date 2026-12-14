<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\FpoCollectiveListing;
use App\Models\FpoFarmerMembership;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\ProduceLot;
use App\Models\User;
use App\Services\ProduceInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseA4InventoryCentralizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_produce_lot_withdraw_and_update_protect_reserved_and_aggregated_stock(): void
    {
        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-a4', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $otherFarmer = User::factory()->create(['role' => 'farmer', 'district' => 'Surat']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-A4-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 300,
            'reserved_quantity_kg' => 200,
            'sold_quantity_kg' => 0,
            'aggregated_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'farming_method' => 'conventional',
            'status' => ProduceLot::STATUS_PARTIALLY_SOLD,
        ]);

        // Unauthorized farmer cannot update or withdraw
        $this->actingAs($otherFarmer)->post(route('farmer.lots.withdraw', $lot->id))->assertStatus(403);

        // Cannot withdraw lot while reserved stock exists
        $this->actingAs($farmer)
            ->post(route('farmer.lots.withdraw', $lot->id))
            ->assertSessionHasErrors(['lot']);
        $this->assertSame(ProduceLot::STATUS_PARTIALLY_SOLD, $lot->fresh()->status);

        // Cannot reduce lot quantity below committed 200 kg
        $this->actingAs($farmer)
            ->put(route('farmer.lots.update', $lot->id), [
                'variety' => 'Lokwan',
                'quantity' => 150,
                'unit' => 'kg',
                'district' => 'Rajkot',
                'pincode' => '360001',
                'harvest_date' => now()->subDays(2)->toDateString(),
                'farming_method' => 'conventional',
            ])
            ->assertSessionHasErrors(['quantity']);
        $this->assertEquals(500.0, (float) $lot->fresh()->quantity_in_kg);

        // Valid increase preserves reserved 200 kg and sets available to 400 kg
        $this->actingAs($farmer)
            ->put(route('farmer.lots.update', $lot->id), [
                'variety' => 'Lokwan',
                'quantity' => 600,
                'unit' => 'kg',
                'district' => 'Rajkot',
                'pincode' => '360001',
                'harvest_date' => now()->subDays(2)->toDateString(),
                'farming_method' => 'conventional',
            ])
            ->assertSessionHasNoErrors();
        $this->assertEquals(400.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->fresh()->reserved_quantity_kg);

        // Once reserved reaches 0, withdraw succeeds cleanly
        app(ProduceInventoryService::class)->releaseStock($lot->id, null, null, 200);
        $this->actingAs($farmer)->post(route('farmer.lots.withdraw', $lot->id))->assertSessionHasNoErrors();
        $this->assertSame(ProduceLot::STATUS_CANCELLED, $lot->fresh()->status);
        $this->assertEquals(0.0, (float) $lot->fresh()->available_quantity_kg);
    }

    public function test_fpo_collective_withdraw_blocks_when_reserved_and_releases_uncommitted_aggregations(): void
    {
        $crop = Crop::create(['en_name' => 'Cumin', 'hi_name' => 'जीरा', 'gu_name' => 'જીરું', 'slug' => 'cumin-a4', 'category' => 'Spices', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $fpoUser = User::factory()->create(['role' => 'fpo', 'district' => 'Unjha']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Unjha']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'Unjha FPO',
            'slug' => 'unjha-fpo-a4',
            'organization_type' => 'FPC',
            'registration_number' => 'REG-A4-01',
            'incorporation_year' => 2022,
            'registered_address' => 'APMC Unjha',
            'district' => 'Mehsana',
            'state' => 'Gujarat',
            'pincode' => '384170',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'fpo@a4.in',
            'contact_phone' => '9876543200',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);
        FpoFarmerMembership::create(['fpo_organization_id' => $fpoOrg->id, 'farmer_user_id' => $farmer->id, 'membership_number' => 'MEM-A4-01', 'joined_at' => now(), 'status' => 'active']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-A4-FPO',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'GC-4',
            'quantity' => 500,
            'unit' => 'kg',
            'quantity_in_kg' => 500,
            'available_quantity_kg' => 500,
            'reserved_quantity_kg' => 0,
            'aggregated_quantity_kg' => 0,
            'district' => 'Mehsana',
            'pincode' => '384170',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        // Create collective listing with 200 kg committed via ProduceInventoryService
        $this->actingAs($fpoUser)->post(route('fpo.collective.store'), [
            'title' => 'Unjha GC-4 Cumin Collective',
            'crop_slug' => $crop->slug,
            'variety' => 'GC-4',
            'approved_grade' => 'A',
            'district' => 'Mehsana',
            'pincode' => '384170',
            'listing_price_per_kg' => 210,
            'minimum_order_kg' => 50,
            'contributions' => [
                ['produce_lot_id' => $lot->id, 'quantity_kg' => 200],
            ],
        ])->assertSessionHasNoErrors();

        $listing = FpoCollectiveListing::firstOrFail();
        $this->assertEquals(300.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertEquals(200.0, (float) $lot->fresh()->aggregated_quantity_kg);

        // Simulate active buyer reservation on collective listing -> withdraw must fail
        app(ProduceInventoryService::class)->reserveStock(null, null, $listing->id, 100);
        $this->actingAs($fpoUser)
            ->post(route('fpo.collective.withdraw', $listing->id))
            ->assertSessionHasErrors(['listing']);

        // Release reservation -> withdraw succeeds and restores lot stock cleanly
        app(ProduceInventoryService::class)->releaseStock(null, null, $listing->id, 100);
        $this->actingAs($fpoUser)
            ->post(route('fpo.collective.withdraw', $listing->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(FpoCollectiveListing::STATUS_WITHDRAWN, $listing->fresh()->status);
        $this->assertEquals(500.0, (float) $lot->fresh()->available_quantity_kg);
        $this->assertEquals(0.0, (float) $lot->fresh()->aggregated_quantity_kg);
        $this->assertEquals(0.0, (float) $lot->fresh()->reserved_quantity_kg);
    }
}
