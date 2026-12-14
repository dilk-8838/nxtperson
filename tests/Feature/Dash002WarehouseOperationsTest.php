<?php

namespace Tests\Feature;

use App\Models\BuyerOrganization;
use App\Models\InventoryLedgerEntry;
use App\Models\InventoryLotBalance;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Models\WarehouseStaffMembership;
use App\Services\Dashboard\WarehouseMetricsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Dash002WarehouseOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function createWarehouseFixture(): array
    {
        $owner = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $org = BuyerOrganization::create([
            'name' => 'Test Agro Org',
            'slug' => 'test-agro-org',
            'buyer_type' => 'processor',
            'contact_email' => 'org@test.example',
            'contact_phone' => '9876543210',
            'operating_address' => 'Plot 1, GIDC',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380001',
            'status' => 'active',
        ]);
        $warehouse = Warehouse::create([
            'code' => 'WH-TEST-01',
            'name' => 'Primary Test Facility',
            'owner_buyer_org_id' => $org->id,
            'operator_buyer_org_id' => $org->id,
            'address' => 'Plot 1',
            'district' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380001',
            'total_capacity_kg' => 1000,
            'status' => 'active',
        ]);
        $manager = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        WarehouseStaffMembership::create([
            'warehouse_id' => $warehouse->id,
            'user_id' => $manager->id,
            'role_in_facility' => WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER,
            'status' => WarehouseStaffMembership::STATUS_ACTIVE,
        ]);

        return compact('owner', 'org', 'warehouse', 'manager');
    }

    public function test_warehouse_manager_can_access_all_operations_centre_tabs(): void
    {
        ['warehouse' => $warehouse, 'manager' => $manager] = $this->createWarehouseFixture();

        foreach (WarehouseMetricsProvider::VALID_TABS as $tab) {
            $response = $this->actingAs($manager)
                ->get(route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => $tab]));

            $response->assertOk();
            $response->assertSee($warehouse->name);
            $response->assertDontSee('aria-label="Farmer Quick Navigation"', false);
        }
    }

    public function test_unauthorized_user_cannot_view_other_warehouse(): void
    {
        ['warehouse' => $warehouse] = $this->createWarehouseFixture();
        $stranger = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $this->actingAs($stranger)
            ->get(route('enterprise.warehouses.show', $warehouse->id))
            ->assertForbidden();
    }

    public function test_metrics_provider_does_not_aggregate_mixed_units(): void
    {
        ['warehouse' => $warehouse, 'manager' => $manager] = $this->createWarehouseFixture();
        $comp = WarehouseCompartment::create([
            'warehouse_id' => $warehouse->id,
            'code' => 'BIN-1',
            'name' => 'Storage Bin 1',
            'type' => 'bin',
            'is_quarantine_zone' => false,
        ]);

        InventoryLotBalance::create([
            'warehouse_id' => $warehouse->id,
            'compartment_id' => $comp->id,
            'commodity_name' => 'Wheat',
            'assigned_grade' => 'A',
            'canonical_unit' => 'kg',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $warehouse->owner_buyer_org_id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(250),
            'is_quarantined' => false,
        ]);
        InventoryLotBalance::create([
            'warehouse_id' => $warehouse->id,
            'compartment_id' => $comp->id,
            'commodity_name' => 'Cotton',
            'assigned_grade' => 'A',
            'canonical_unit' => 'bag',
            'custody_owner_type' => 'buyer_org',
            'custody_owner_id' => $warehouse->owner_buyer_org_id,
            'balance_micro_units' => InventoryLedgerEntry::toMicroUnits(10),
            'is_quarantined' => true,
        ]);

        $metrics = collect(app(WarehouseMetricsProvider::class)->metricsFor($manager, ['warehouse' => $warehouse]))
            ->keyBy('key');

        $this->assertSame(2, $metrics->get('active_lots')['value']);
        $this->assertSame(1, $metrics->get('available_balances')['value']);
        $this->assertSame(1, $metrics->get('quarantined_balances')['value']);
        $this->assertSame('—', $metrics->get('storage_utilization')['value']);
        $this->assertStringContainsString('Mixed units', $metrics->get('storage_utilization')['subtitle']);
    }

    public function test_authorized_warehouse_list_excludes_unrelated_facilities(): void
    {
        ['warehouse' => $warehouse, 'manager' => $manager, 'org' => $org] = $this->createWarehouseFixture();
        $otherWarehouse = Warehouse::create([
            'code' => 'WH-OTHER-99',
            'name' => 'Unrelated Facility',
            'owner_buyer_org_id' => $org->id,
            'operator_buyer_org_id' => $org->id,
            'address' => 'Plot 9',
            'district' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395001',
            'status' => 'active',
        ]);

        $authorized = app(WarehouseMetricsProvider::class)->authorizedWarehousesFor($manager);

        $this->assertTrue($authorized->contains('id', $warehouse->id));
        $this->assertFalse($authorized->contains('id', $otherWarehouse->id));
    }

    public function test_login_page_hides_demo_otp_notice_when_demo_mode_disabled(): void
    {
        config(['app.demo_mode' => false]);

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('123456');
        $response->assertDontSee('Demonstration Onboarding Policy');
    }

    public function test_farmer_mobile_dock_visible_for_public_and_farmer_only(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Farmer Quick Navigation"', false);

        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $this->actingAs($farmer)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('aria-label="Farmer Quick Navigation"', false);

        ['manager' => $manager] = $this->createWarehouseFixture();
        $this->actingAs($manager)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertDontSee('aria-label="Farmer Quick Navigation"', false);
    }
}
