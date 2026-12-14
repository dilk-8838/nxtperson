<?php

namespace Tests\Feature;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\Dashboard\BuyerMetricsProvider;
use App\Services\Dashboard\SupplierMetricsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiCBuyerSupplierDistributorTest extends TestCase
{
    use RefreshDatabase;

    private function makeBuyerOrg(string $slug): BuyerOrganization
    {
        return BuyerOrganization::create([
            'name' => "Buyer {$slug}", 'slug' => $slug, 'buyer_type' => 'processor',
            'contact_email' => "{$slug}@buyer.example", 'contact_phone' => '9876543210',
            'operating_address' => 'Plot 1', 'district' => 'Ahmedabad', 'state' => 'Gujarat',
            'pincode' => '380001', 'status' => 'active',
        ]);
    }

    private function makeSupplierOrg(string $slug): SupplierOrganization
    {
        return SupplierOrganization::create([
            'name' => "Supplier {$slug}", 'slug' => $slug, 'category' => 'multi_category',
            'authorized_representative_name' => 'Authorized Rep',
            'contact_email' => "{$slug}@sup.example", 'contact_phone' => '9876543211',
            'operating_address' => 'GIDC 1', 'district' => 'Anand', 'state' => 'Gujarat',
            'pincode' => '388001', 'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
    }

    public function test_buyer_dashboard_tabs_kpis_and_org_isolation(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $seller = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $org1 = $this->makeBuyerOrg('b-one');
        $org2 = $this->makeBuyerOrg('b-two');

        BuyerMember::create([
            'buyer_organization_id' => $org1->id, 'user_id' => $buyer->id,
            'role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE,
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-B1-OPEN', 'buyer_id' => $buyer->id, 'buyer_organization_id' => $org1->id,
            'seller_user_id' => $seller->id, 'seller_type' => 'supplier', 'item_type' => 'input',
            'item_description' => 'Seeds', 'quantity' => 50, 'unit' => 'bag', 'unit_price' => 100,
            'subtotal' => 5000, 'total_amount' => 5000, 'delivery_address' => 'A',
            'delivery_district' => 'Ahmedabad', 'delivery_pincode' => '380001',
            'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $otherBuyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        PurchaseOrder::create([
            'po_number' => 'PO-B2-SECRET', 'buyer_id' => $otherBuyer->id, 'buyer_organization_id' => $org2->id,
            'seller_user_id' => $seller->id, 'seller_type' => 'supplier', 'item_type' => 'input',
            'item_description' => 'Secret Fertilizer', 'quantity' => 10, 'unit' => 'bag', 'unit_price' => 100,
            'subtotal' => 1000, 'total_amount' => 1000, 'delivery_address' => 'B',
            'delivery_district' => 'Surat', 'delivery_pincode' => '395001',
            'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->assertSame('buyer', $buyer->operationalContext());
        $this->assertSame('Buyer Operations Centre', $buyer->operationalDashboardName());

        $metrics = collect(app(BuyerMetricsProvider::class)->metricsFor($buyer, ['organization' => $org1]))->keyBy('key');
        $this->assertSame(1, $metrics->get('active_orders')['value']);

        foreach (BuyerMetricsProvider::VALID_TABS as $tab) {
            $resp = $this->actingAs($buyer)->get(route('buyer.dashboard', ['tab' => $tab]));
            $resp->assertOk();
            $resp->assertDontSee('PO-B2-SECRET');
            $resp->assertDontSee('aria-label="Farmer Quick Navigation"', false);
        }

        $this->actingAs($buyer)->get(route('buyer.dashboard', ['org' => $org2->id]))->assertForbidden();
    }

    public function test_supplier_and_distributor_dashboards_share_backend_with_isolation(): void
    {
        $sup = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $dist = User::factory()->create(['role' => 'distributor', 'status' => 'active']);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);

        $orgSup = $this->makeSupplierOrg('sup-alpha');
        $orgDist = $this->makeSupplierOrg('dist-beta');

        SupplierMember::create([
            'supplier_organization_id' => $orgSup->id, 'user_id' => $sup->id,
            'role_in_org' => 'owner', 'status' => SupplierMember::STATUS_ACTIVE, 'is_primary_contact' => true,
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $orgDist->id, 'user_id' => $dist->id,
            'role_in_org' => 'owner', 'status' => SupplierMember::STATUS_ACTIVE, 'is_primary_contact' => true,
        ]);

        $mfr = Manufacturer::create([
            'name' => 'Test Agro Mfg', 'slug' => 'test-agro-mfg', 'category' => 'seeds',
            'hq_location' => 'Ahmedabad, Gujarat',
        ]);

        Product::create([
            'manufacturer_id' => $mfr->id,
            'supplier_organization_id' => $orgSup->id, 'category_slug' => 'seeds',
            'name' => 'Alpha Hybrid Seed', 'slug' => 'alpha-hybrid-seed', 'unit' => 'bag',
            'description' => 'Certified hybrid seed.',
            'is_active' => true, 'is_available' => true,
        ]);
        Product::create([
            'manufacturer_id' => $mfr->id,
            'supplier_organization_id' => $orgDist->id, 'category_slug' => 'fertilizers',
            'name' => 'Beta Bio Fertilizer', 'slug' => 'beta-bio-fertilizer', 'unit' => 'bag',
            'description' => 'Bio fertilizer input.',
            'is_active' => true, 'is_available' => true,
        ]);

        PurchaseOrder::create([
            'po_number' => 'PO-DIST-1', 'buyer_id' => $buyer->id,
            'seller_user_id' => $dist->id, 'seller_type' => 'supplier',
            'supplier_organization_id' => $orgDist->id, 'item_type' => 'input',
            'item_description' => 'Beta Bio Fertilizer', 'quantity' => 20, 'unit' => 'bag',
            'unit_price' => 500, 'subtotal' => 10000, 'total_amount' => 10000,
            'delivery_address' => 'Farm Rd', 'delivery_district' => 'Anand', 'delivery_pincode' => '388001',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        // Operational context checks
        $this->assertSame('supplier', $sup->operationalContext());
        $this->assertSame(route('supplier.dashboard'), $sup->authorizedDashboardUrl());
        $this->assertSame('Supplier Operations Centre', $sup->operationalDashboardName());

        $this->assertSame('distributor', $dist->operationalContext());
        $this->assertSame(route('distributor.dashboard'), $dist->authorizedDashboardUrl());
        $this->assertSame('Distributor Operations Centre', $dist->operationalDashboardName());

        // Supplier sees ONLY Alpha product
        foreach (SupplierMetricsProvider::VALID_TABS as $tab) {
            $resp = $this->actingAs($sup)->get(route('supplier.dashboard', ['tab' => $tab]));
            $resp->assertOk();
            $resp->assertDontSee('Beta Bio Fertilizer');
            $resp->assertDontSee('aria-label="Farmer Quick Navigation"', false);
        }

        // Distributor gets dedicated route, sees ONLY Beta product & order, Distributor labels
        foreach (SupplierMetricsProvider::VALID_TABS as $tab) {
            $resp = $this->actingAs($dist)->get(route('distributor.dashboard', ['tab' => $tab]));
            $resp->assertOk();
            $resp->assertSee('Distributor Operations Centre');
            $resp->assertDontSee('Alpha Hybrid Seed');
            $resp->assertDontSee('aria-label="Farmer Quick Navigation"', false);
        }

        // Unauthorized buyer blocked from distributor dashboard
        $this->actingAs($buyer)->get(route('distributor.dashboard'))->assertForbidden();
    }
}
