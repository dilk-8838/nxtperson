<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Crop;
use App\Models\FpoGateEntry;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\FpoQualityTest;
use App\Models\FpoSample;
use App\Models\LandParcel;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Rating;
use App\Models\RatingCategory;
use App\Models\RatingEvidence;
use App\Models\RatingReport;
use App\Models\Shipment;
use App\Models\SoilTestRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrganizationMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class Phase1SecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth001_production_admin_login_rejects_preview_key_bypass_and_requires_password_hash(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'prod.admin@nxtperson.test',
            'password' => Hash::make('RealStrongAdmin#2026'),
        ]);

        config([
            'app.env' => 'production',
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => 'token-abc-123',
            'app.admin_preview_password' => 'PreviewPass!2026',
        ]);

        // 1. Preview key with wrong password must FAIL in production
        $bypassAttempt = $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'wrong-password',
            'admin_key' => 'token-abc-123',
        ]);
        $bypassAttempt->assertSessionHasErrors('login');
        $this->assertGuest();

        // 2. Preview password that does not match user's actual hash must FAIL in production
        $previewPassAttempt = $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'PreviewPass!2026',
        ]);
        $previewPassAttempt->assertSessionHasErrors('login');
        $this->assertGuest();

        // 3. Real password hash succeeds in production
        $validAttempt = $this->post(route('login.submit'), [
            'login' => $admin->email,
            'password' => 'RealStrongAdmin#2026',
        ]);
        $validAttempt->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_auth002_notifications_require_auth_and_validate_since(): void
    {
        $beforeUserCount = User::count();

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->withSession(['demo_role' => 'buyer'])->get(route('notifications.poll'))->assertRedirect(route('login'));
        $this->post(route('notifications.mark-all-read'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', 'fake-id'))->assertRedirect(route('login'));

        $this->assertSame($beforeUserCount, User::count());

        $user = User::factory()->create(['role' => 'farmer']);
        $this->actingAs($user)
            ->getJson(route('notifications.poll', ['since' => 'not-a-valid-date']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('since');
    }

    public function test_auth003_rating_evidence_blocks_cross_entity_id_collision_and_allows_supplier_member(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('rating_evidence/test.jpg', 'img-bytes');

        $reviewer = User::factory()->create(['role' => 'buyer']);
        $supplierUser = User::factory()->create(['role' => 'supplier']);
        $unrelatedUser = User::factory()->create(['role' => 'farmer']);

        $supplierOrg = SupplierOrganization::create([
            'id' => $unrelatedUser->id, // Intentional ID collision with unrelatedUser->id
            'name' => 'Colliding Org',
            'slug' => 'colliding-org-'.uniqid(),
            'category' => 'seeds',
            'description' => 'Test org',
            'authorized_representative_name' => $supplierUser->name,
            'contact_email' => $supplierUser->email,
            'contact_phone' => '9876501111',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $supplierOrg->id,
            'user_id' => $supplierUser->id,
            'role_in_org' => 'owner',
            'is_primary_contact' => true,
        ]);

        $category = RatingCategory::create([
            'name' => 'Quality',
            'slug' => 'quality-'.uniqid(),
            'entity_type' => 'supplier',
            'target_role' => 'supplier',
            'weight' => 1.0,
        ]);

        $rating = Rating::create([
            'reviewer_id' => $reviewer->id,
            'reviewer_role' => 'buyer',
            'target_type' => SupplierOrganization::class,
            'target_id' => $supplierOrg->id,
            'target_role' => 'supplier',
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => 999999,
            'overall_rating' => 5.0,
            'overall_score' => 5.0,
            'status' => 'published',
        ]);

        $evidence = RatingEvidence::create([
            'rating_id' => $rating->id,
            'category_id' => $category->id,
            'uploaded_by' => $reviewer->id,
            'original_filename' => 'test.jpg',
            'file_name' => 'test.jpg',
            'storage_path' => 'rating_evidence/test.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 9,
        ]);

        // Unrelated user whose users.id == supplier_org.id MUST be blocked (403)
        $this->actingAs($unrelatedUser)
            ->get(route('ratings.evidence.show', $evidence->id))
            ->assertStatus(403);

        // Actual SupplierMember MUST be allowed (200)
        $this->actingAs($supplierUser)
            ->get(route('ratings.evidence.show', $evidence->id))
            ->assertOk();
    }

    public function test_auth004_shipment_mark_arrived_with_null_warehouse_denies_seller_and_allows_buyer(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'farmer']);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-AUTH4-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'warehouse_id' => null,
            'item_type' => 'produce',
            'item_description' => 'Cotton',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 50,
            'subtotal' => 5000,
            'total_amount' => 5000,
            'delivery_address' => 'Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_DISPATCHED,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-AUTH4-001',
            'purchase_order_id' => $po->id,
            'warehouse_id' => null,
            'transporter_name' => 'Test',
            'vehicle_number' => 'GJ-01-XX-0001',
            'driver_name' => 'Driver',
            'driver_phone' => '9876543210',
            'status' => Shipment::STATUS_DISPATCHED,
            'dispatch_authorized_by' => $seller->id,
        ]);

        $this->assertFalse($seller->can('markArrived', $shipment));
        $this->assertTrue($buyer->can('markArrived', $shipment));
    }

    public function test_auth005_sell_produce_and_farmer_lots_require_auth_even_with_demo_role_session(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer']);
        $crop = Crop::create([
            'en_name' => 'Wheat',
            'hi_name' => 'गेहूं',
            'gu_name' => 'ઘઉં',
            'slug' => 'wheat-auth5',
            'category' => 'Cereals',
            'season' => 'Rabi',
            'optimal_temp' => '15-25°C',
        ]);
        $lot = ProduceLot::create([
            'lot_number' => 'LOT-AUTH5-01',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 100,
            'unit' => 'kg',
            'quantity_in_kg' => 100,
            'available_quantity_kg' => 100,
            'reserved_quantity_kg' => 0,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->toDateString(),
            'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE,
        ]);

        $this->withSession(['demo_role' => 'farmer'])
            ->get(route('farmer.sell.create'))
            ->assertRedirect(route('login'));

        $this->withSession(['demo_role' => 'farmer'])
            ->get(route('farmer.lots.show', $lot->id))
            ->assertRedirect(route('login'));
    }

    public function test_auth006_fpo_qa_self_approval_blocked_by_default_and_invalid_operator_rejected(): void
    {
        $fpoUser = User::factory()->create(['role' => 'fpo']);
        $otherFpoUser = User::factory()->create(['role' => 'fpo']);
        $admin = User::factory()->create(['role' => 'admin']);

        $fpoOrg = FpoOrganization::create([
            'name' => 'Auth6 FPO',
            'slug' => 'auth6-fpo-'.uniqid(),
            'organization_type' => 'FPC',
            'registration_number' => 'REG-A6-'.uniqid(),
            'incorporation_year' => 2022,
            'registered_address' => 'Rajkot',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => $fpoUser->name,
            'contact_email' => 'a6@fpo.in',
            'contact_phone' => '9876543210',
            'verification_status' => FpoOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);

        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id, 'role_in_fpo' => 'admin', 'is_primary' => true]);
        FpoMember::create(['fpo_organization_id' => $fpoOrg->id, 'user_id' => $otherFpoUser->id, 'role_in_fpo' => 'qa_officer', 'is_primary' => false]);

        $entry = FpoGateEntry::create([
            'entry_number' => 'GE-A6-001',
            'fpo_organization_id' => $fpoOrg->id,
            'entry_date_time' => now(),
            'gate_point' => 'Gate 1',
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'crop_name' => 'Wheat',
            'declared_quantity' => 500,
            'declared_unit' => 'kg',
            'status' => FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL,
            'created_by' => $fpoUser->id,
            'delivering_party_name' => 'Farmer A',
        ]);

        $sample = FpoSample::create([
            'fpo_gate_entry_id' => $entry->id,
            'sample_number' => 'SMP-A6-001',
            'sample_code' => 'SMP-A6-001',
            'crop_name' => 'Wheat',
            'collected_by' => $fpoUser->id,
            'collector_name' => $fpoUser->name,
            'sample_date_time' => now(),
            'collected_at' => now(),
            'sample_quantity' => 500,
            'sample_weight_grams' => 500,
        ]);

        FpoQualityTest::create([
            'fpo_sample_id' => $sample->id,
            'test_number' => 'TST-A6-001',
            'test_type' => 'moisture',
            'parameter_name' => 'Moisture Content',
            'measured_value' => 9.0,
            'unit' => '%',
            'outcome' => 'pass',
            'tested_by' => $fpoUser->id,
            'tester_name' => $fpoUser->name,
            'tested_at' => now(),
            'is_superseded' => false,
        ]);

        $this->assertFalse($fpoUser->can('approveQuality', $entry));
        $this->assertTrue($otherFpoUser->can('approveQuality', $entry));

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'A6 Buyer Org',
            'contact_email' => 'a6@buyer.in',
            'contact_phone' => '9876549999',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], User::factory()->create(['role' => 'buyer']));

        $warehouse = Warehouse::create([
            'code' => 'WH-A6-1',
            'name' => 'A6 Warehouse',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.enterprise.warehouses.replace-operator', $warehouse->id), [
                'operator_type' => 'buyer',
                'operator_id' => 999999,
            ])
            ->assertSessionHasErrors('operator_id');
    }

    public function test_sec001_advisory_signed_token_access_revocation_and_public_mutation_block(): void
    {
        Crop::create([
            'en_name' => 'Cotton',
            'hi_name' => 'कपास',
            'gu_name' => 'કપાસ',
            'slug' => 'cotton',
            'category' => 'Cash Crops',
            'season' => 'Kharif',
            'optimal_temp' => '25-35°C',
        ]);

        // Public submission succeeds and issues signed tracking URL
        $submit = $this->post(route('advisory.store'), [
            'crop_slug' => 'cotton',
            'issue_description' => 'Yellowing leaves observed on cotton plants in Rajkot.',
            'farmer_name' => 'Public Farmer',
            'farmer_phone' => '9876500123',
            'farmer_district' => 'Rajkot',
        ]);

        $signedUrl = $submit->headers->get('Location');
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('signature=', $signedUrl);

        $advisory = Advisory::where('farmer_phone', '9876500123')->firstOrFail();

        // Signed link grants private view
        $this->get($signedUrl)->assertOk()->assertSee($advisory->ticket_number);

        // Unsigned / tampered link is denied (403)
        $this->get(route('advisory.show', $advisory->ticket_number))->assertStatus(403);
        $this->get($signedUrl.'tampered')->assertStatus(403);

        // Unauthenticated history & escalate are blocked
        $this->get(route('advisory.history'))->assertRedirect(route('login'));
        $this->post(route('advisory.escalate', $advisory->ticket_number))->assertRedirect(route('login'));

        // Another farmer cannot view or escalate
        $otherFarmer = User::factory()->create(['role' => 'farmer', 'phone' => '9111111111']);
        $this->actingAs($otherFarmer)->get(route('advisory.show', $advisory->ticket_number))->assertStatus(403);
        $this->actingAs($otherFarmer)->post(route('advisory.escalate', $advisory->ticket_number))->assertStatus(403);

        // Revoked token is rejected
        Cache::put("revoked:advisory:{$advisory->ticket_number}", true, now()->addDay());
        $this->get($signedUrl)->assertStatus(403);
    }

    public function test_sec002_soil_test_signed_token_access_and_sequential_id_protection(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'phone' => '9888877777']);

        $submit = $this->post(route('soil.book'), [
            'farmer_name' => 'Guest Soil Farmer',
            'phone' => '9898000111',
            'farm_name' => 'Guest Farm',
            'district' => 'Rajkot',
            'area_acres' => 3.5,
            'testing_package' => 'standard_npk',
            'preferred_date' => now()->addDays(2)->toDateString(),
        ]);

        $signedUrl = $submit->headers->get('Location');
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('signature=', $signedUrl);

        $soil = SoilTestRequest::where('phone', '9898000111')->firstOrFail();

        // Signed URL works
        $this->get($signedUrl)->assertOk()->assertSee($soil->request_number);

        // Unsigned sequential ID enumeration blocked (403)
        $this->get(route('soil.show', $soil->id))->assertStatus(403);

        // Unrelated farmer cannot view guest's soil request or see it in index
        $this->actingAs($farmer)->get(route('soil.show', $soil->id))->assertStatus(403);
        $this->actingAs($farmer)->get(route('soil.index'))->assertOk()->assertDontSee($soil->request_number);

        // Expired signed URL is rejected
        $expiredUrl = URL::temporarySignedRoute('soil.show', now()->subMinute(), ['soilTestRequest' => $soil->id]);
        $this->get($expiredUrl)->assertStatus(403);
    }

    public function test_sec003_and_sec004_login_throttles_and_regenerates_session(): void
    {
        $user = User::factory()->create([
            'role' => 'farmer',
            'email' => 'session.farmer@nxtperson.test',
            'password' => Hash::make('FarmerPass#2026'),
        ]);

        $this->startSession();
        $oldSessionId = session()->getId();

        $this->post(route('login.submit'), [
            'login' => $user->email,
            'password' => 'FarmerPass#2026',
        ])->assertRedirect(route('farmer.dashboard'));

        $this->assertNotSame($oldSessionId, session()->getId());

        $this->post(route('logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'login' => $user->email,
                'password' => 'wrong',
            ]);
        }

        $this->post(route('login.submit'), [
            'login' => $user->email,
            'password' => 'FarmerPass#2026',
        ])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_sec005_and_sec006_district_advisory_isolation_parcel_auth_and_duplicate_report_block(): void
    {
        $farmerA = User::factory()->create(['role' => 'farmer', 'phone' => '9700000001', 'district' => 'Rajkot']);
        $farmerB = User::factory()->create(['role' => 'farmer', 'phone' => '9700000002', 'district' => 'Rajkot']);

        Crop::create([
            'en_name' => 'Groundnut',
            'hi_name' => 'मूंगफली',
            'gu_name' => 'મગફળી',
            'slug' => 'groundnut-sec5',
            'category' => 'Oilseeds',
            'season' => 'Kharif',
            'optimal_temp' => '25-35°C',
        ]);

        Advisory::create([
            'ticket_number' => 'NX-SEC5-1001',
            'crop_slug' => 'groundnut-sec5',
            'farmer_name' => 'Farmer B Private',
            'farmer_phone' => $farmerB->phone,
            'farmer_district' => 'Rajkot',
            'issue_description' => 'Private issue B',
            'symptom_key' => 'stress',
            'ai_diagnosis_title' => 'Stress',
            'ai_diagnosis_description' => 'Desc',
            'ai_recommended_solution' => 'Sol',
            'status' => 'ai_analyzed',
        ]);

        $this->actingAs($farmerA)
            ->get(route('farmer.advisory'))
            ->assertOk()
            ->assertDontSee('NX-SEC5-1001');

        $parcel = LandParcel::create([
            'parcel_code' => 'PCL-SEC6-01',
            'farmer_id' => $farmerB->id,
            'farm_name' => 'B Private Farm',
            'district' => 'Rajkot',
            'area_acres' => 5.0,
            'crop_name' => 'Cotton',
            'imagery_date' => now()->toDateString(),
            'center_latitude' => 22.3,
            'center_longitude' => 70.8,
        ]);

        Auth::logout();
        $this->get(route('api.parcels.data', $parcel->id))->assertStatus(401);
        $this->actingAs($farmerA)->get(route('api.parcels.data', $parcel->id))->assertStatus(403);
        $this->actingAs($farmerB)->get(route('api.parcels.data', $parcel->id))->assertOk();

        $rating = Rating::create([
            'reviewer_id' => $farmerB->id,
            'reviewer_role' => 'farmer',
            'target_type' => User::class,
            'target_id' => $farmerA->id,
            'target_role' => 'farmer',
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => 88888,
            'overall_rating' => 4.0,
            'overall_score' => 4.0,
            'status' => 'published',
        ]);

        $farmerC = User::factory()->create(['role' => 'farmer', 'phone' => '9700000003', 'district' => 'Rajkot']);
        $this->actingAs($farmerC)->post(route('ratings.report', $rating->id), ['reason' => 'Spam'])->assertSessionHasNoErrors();
        $this->actingAs($farmerC)->post(route('ratings.report', $rating->id), ['reason' => 'Spam'])->assertSessionHasErrors('reason');
        $this->assertSame(1, RatingReport::where('rating_id', $rating->id)->where('reported_by', $farmerC->id)->count());
    }
}
