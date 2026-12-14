<?php

namespace Tests\Feature;

use App\Models\OutboxEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseEEnterpriseUiAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_warehouse_validates_operator_org_existence_active_status_and_user_authority(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $otherUser = User::factory()->create(['role' => 'buyer']);

        $svc = app(OrganizationMembershipService::class);
        $ownerOrg = $svc->createBuyerOrganizationWithOwner([
            'name' => 'Owner Org',
            'contact_email' => 'owner@org.test',
            'contact_phone' => '9876543001',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $owner);

        $unauthorizedOperatorOrg = $svc->createLogisticsOrganizationWithOwner([
            'name' => 'Unauthorized 3PL',
            'contact_email' => '3pl@other.test',
            'contact_phone' => '9876543002',
            'operating_address' => 'Mundra',
            'district' => 'Kutch',
        ], $otherUser);

        // 1. User cannot bind a 3PL operator org they don't control (403)
        $this->actingAs($owner)
            ->post(route('enterprise.warehouses.store'), [
                'name' => 'Unauthorized Hub',
                'owner_type' => 'buyer',
                'owner_id' => $ownerOrg->id,
                'operator_type' => 'logistics',
                'operator_id' => $unauthorizedOperatorOrg->id,
                'address' => 'Plot 1',
                'district' => 'Rajkot',
            ])
            ->assertStatus(403);

        // 2. User cannot bind a suspended operator org even if they own it
        $ownOperatorOrg = $svc->createLogisticsOrganizationWithOwner([
            'name' => 'Suspended 3PL',
            'contact_email' => 'susp@org.test',
            'contact_phone' => '9876543003',
            'operating_address' => 'Mundra',
            'district' => 'Kutch',
        ], $owner);
        $ownOperatorOrg->update(['status' => 'suspended']);

        $this->actingAs($owner)
            ->post(route('enterprise.warehouses.store'), [
                'name' => 'Suspended Hub',
                'owner_type' => 'buyer',
                'owner_id' => $ownerOrg->id,
                'operator_type' => 'logistics',
                'operator_id' => $ownOperatorOrg->id,
                'address' => 'Plot 1',
                'district' => 'Rajkot',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('warehouses', ['name' => 'Suspended Hub']);

        // 3. Active & authorized operator org succeeds
        $ownOperatorOrg->update(['status' => 'active']);
        $this->actingAs($owner)
            ->post(route('enterprise.warehouses.store'), [
                'name' => 'Authorized Hub',
                'owner_type' => 'buyer',
                'owner_id' => $ownerOrg->id,
                'operator_type' => 'logistics',
                'operator_id' => $ownOperatorOrg->id,
                'address' => 'Plot 1',
                'district' => 'Rajkot',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('warehouses', ['name' => 'Authorized Hub']);
    }

    public function test_enterprise_views_render_forms_and_admin_outbox_retry_is_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);

        $svc = app(OrganizationMembershipService::class);
        $buyerOrg = $svc->createBuyerOrganizationWithOwner([
            'name' => 'UI Org',
            'contact_email' => 'ui@org.test',
            'contact_phone' => '9876543009',
            'operating_address' => 'Sanand',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-PHE-01',
            'name' => 'UI Test Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        // Enterprise index renders navbar shortcuts and warehouse registration form
        $this->actingAs($buyer)
            ->get(route('enterprise.index'))
            ->assertOk()
            ->assertSee('Register Warehouse Facility')
            ->assertSee(route('disputes.index'));

        // Warehouse show renders compartment (facility tab) and staff assignment (team tab) forms
        $this->actingAs($buyer)
            ->get(route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'facility']))
            ->assertOk()
            ->assertSee('Add Compartment / Quarantine Zone');

        $this->actingAs($buyer)
            ->get(route('enterprise.warehouses.show', ['warehouse' => $warehouse->id, 'tab' => 'team']))
            ->assertOk()
            ->assertSee('Assign Warehouse Staff');

        // Outbox retry endpoint protected from non-admins
        $event = OutboxEvent::create([
            'deduplication_key' => 'phe-test-evt-1',
            'event_type' => 'PoSlaReminder',
            'aggregate_type' => 'purchase_order',
            'aggregate_id' => 1,
            'payload' => ['order_id' => 1],
            'status' => OutboxEvent::STATUS_PERMANENTLY_FAILED,
            'attempts' => 5,
            'max_attempts' => 5,
            'available_at' => now(),
            'last_error' => 'Sample error',
        ]);

        $this->actingAs($buyer)
            ->post(route('admin.enterprise.outbox.retry', $event->id))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.enterprise.index'))
            ->assertOk()
            ->assertSee('Outbox Failed &amp; Permanently Failed Events', false)
            ->assertSee('Retry Now');

        $this->actingAs($admin)
            ->post(route('admin.enterprise.outbox.retry', $event->id))
            ->assertRedirect(route('admin.enterprise.index'));

        $event->refresh();
        $this->assertEquals(OutboxEvent::STATUS_PENDING, $event->status);
    }
}
