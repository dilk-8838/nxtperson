<?php

namespace Tests\Feature;

use App\Models\CorporateEnquiry;
use App\Models\LogisticsOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch7EnterpriseUiAndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_enterprise_portal_and_admin_oversight_pages_render_and_replace_suspended_operator(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $buyerUser = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $logisticsUser = User::factory()->create(['role' => 'supplier', 'status' => 'active']);

        $orgService = app(OrganizationMembershipService::class);
        $buyerOrg = $orgService->createBuyerOrganizationWithOwner([
            'name' => 'Portal Buyer Corp',
            'contact_email' => 'portal@buyer.in',
            'contact_phone' => '9876500100',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyerUser);

        $oldOperator = $orgService->createLogisticsOrganizationWithOwner([
            'name' => 'Suspended 3PL Co',
            'contact_email' => 'old@3pl.in',
            'contact_phone' => '9876500101',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], $logisticsUser);

        $newOperator = $orgService->createLogisticsOrganizationWithOwner([
            'name' => 'Replacement 3PL Co',
            'contact_email' => 'new@3pl.in',
            'contact_phone' => '9876500102',
            'operating_address' => 'Rajkot',
            'district' => 'Rajkot',
        ], User::factory()->create());

        $warehouse = Warehouse::create([
            'code' => 'WH-UI-1',
            'name' => 'UI Integration Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_logistics_org_id' => $oldOperator->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        // 1. Enterprise Portal & Warehouse view render
        $this->actingAs($buyerUser)->get(route('enterprise.index'))
            ->assertOk()
            ->assertSee('Portal Buyer Corp')
            ->assertSee('UI Integration Hub');

        $this->actingAs($buyerUser)->get(route('enterprise.warehouses.show', $warehouse->id))
            ->assertOk()
            ->assertSee('WH-UI-1');

        // 2. Admin Enterprise Oversight & Controlled Operator Replacement
        CorporateEnquiry::create([
            'enquiry_number' => 'ENQ-TEST-1',
            'type' => CorporateEnquiry::TYPE_CONTACT,
            'name' => 'Test Contact',
            'email' => 'test@example.com',
            'subject' => 'Integration Test',
            'message' => 'Testing admin visibility.',
        ]);

        $this->actingAs($admin)->get(route('admin.enterprise.index'))
            ->assertOk()
            ->assertSee('ENQ-TEST-1')
            ->assertSee('UI Integration Hub');

        $this->actingAs($admin)->post(route('admin.enterprise.logistics-orgs.review', $oldOperator->id), [
            'status' => LogisticsOrganization::STATUS_SUSPENDED,
            'verification_status' => 'verified',
        ])->assertRedirect();

        $this->assertSame(LogisticsOrganization::STATUS_SUSPENDED, $oldOperator->fresh()->status);

        $this->actingAs($admin)->post(route('admin.enterprise.warehouses.replace-operator', $warehouse->id), [
            'operator_type' => 'logistics',
            'operator_id' => $newOperator->id,
        ])->assertRedirect();

        $this->assertSame($newOperator->id, $warehouse->fresh()->operator_logistics_org_id);
        $this->assertTrue($warehouse->fresh()->isOperatorActive());
    }
}
