<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\RfqInvitation;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskK15OrganizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_quote_does_not_corrupt_unrelated_null_org_rfq_invitations(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $farmerA = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $farmerB = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'Wheat Bulk Lot',
            'quantity' => 100,
            'unit' => 'kg',
            'delivery_district' => 'Anand',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
        ]);

        $invA = RfqInvitation::create([
            'rfq_id' => $rfq->id,
            'recipient_type' => 'farmer',
            'recipient_user_id' => $farmerA->id,
            'supplier_organization_id' => null,
            'fpo_organization_id' => null,
            'status' => 'pending',
        ]);
        $invB = RfqInvitation::create([
            'rfq_id' => $rfq->id,
            'recipient_type' => 'farmer',
            'recipient_user_id' => $farmerB->id,
            'supplier_organization_id' => null,
            'fpo_organization_id' => null,
            'status' => 'pending',
        ]);

        $this->actingAs($farmerA)->post(route('quotations.store', $rfq), [
            'quoted_quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 25,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('quoted', $invA->fresh()->status);
        $this->assertSame('pending', $invB->fresh()->status);
    }

    public function test_deactivated_org_member_cannot_view_or_withdraw_own_org_quotation(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $exMember = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $org = SupplierOrganization::create([
            'name' => 'Iso Supplier Co',
            'slug' => 'iso-sup-'.Str::lower(Str::random(6)),
            'authorized_representative_name' => 'Iso Rep',
            'operating_address' => 'Rajkot Test Road',
            'contact_email' => 'iso@example.test',
            'contact_phone' => '9876543222',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'verification_status' => 'verified',
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $org->id,
            'user_id' => $exMember->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_INACTIVE,
            'deactivated_at' => now(),
        ]);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'item_type' => 'input',
            'title' => 'Seed Order',
            'quantity' => 50,
            'unit' => 'kg',
            'delivery_district' => 'Rajkot',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_OPEN,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QT-'.Str::upper(Str::random(6)),
            'rfq_id' => $rfq->id,
            'seller_user_id' => $exMember->id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $org->id,
            'quoted_quantity' => 50,
            'unit' => 'kg',
            'unit_price' => 40,
            'total_amount' => 2000,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'status' => Quotation::STATUS_PENDING,
        ]);

        $this->assertFalse($exMember->can('view', $quotation));
        $this->assertFalse($exMember->can('update', $quotation));
    }

    public function test_quotation_cannot_be_accepted_when_rfq_is_closed(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $rfq = Rfq::create([
            'rfq_number' => 'RFQ-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'item_type' => 'produce',
            'title' => 'Closed RFQ Test',
            'quantity' => 20,
            'unit' => 'kg',
            'delivery_district' => 'Anand',
            'target_delivery_date' => now()->addDays(10)->toDateString(),
            'status' => Rfq::STATUS_CANCELLED,
        ]);

        $quotation = Quotation::create([
            'quotation_number' => 'QT-'.Str::upper(Str::random(6)),
            'rfq_id' => $rfq->id,
            'seller_user_id' => $farmer->id,
            'seller_type' => 'farmer',
            'quoted_quantity' => 20,
            'unit' => 'kg',
            'unit_price' => 30,
            'total_amount' => 600,
            'estimated_delivery_date' => now()->addDays(5)->toDateString(),
            'valid_until' => now()->addDays(7)->toDateString(),
            'status' => Quotation::STATUS_PENDING,
        ]);

        $this->actingAs($buyer)
            ->post(route('quotations.accept', $quotation))
            ->assertSessionHasErrors('quotation');

        $this->assertSame(Quotation::STATUS_PENDING, $quotation->fresh()->status);
    }
}
