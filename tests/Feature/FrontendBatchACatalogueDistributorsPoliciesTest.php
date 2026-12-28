<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\DistributorVerificationLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Distributors\GooglePlacesDistributorProvider;
use App\Services\PolicyRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendBatchACatalogueDistributorsPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_search_filter_and_branded_pdf_download(): void
    {
        $mfg = \App\Models\Manufacturer::create([
            'name' => 'NxtAgri Test Mfg',
            'slug' => 'nxtagri-test-mfg',
            'category' => 'seeds',
            'hq_location' => 'Ahmedabad, Gujarat',
        ]);
        $cat = ProductCategory::firstOrCreate(
            ['slug' => 'seeds-test'],
            ['name' => 'Seeds', 'description' => 'Certified seeds', 'icon' => 'leaf']
        );
        Product::create([
            'manufacturer_id' => $mfg->id,
            'category_slug' => $cat->slug,
            'name' => 'Hybrid Cotton Seed Batch',
            'slug' => 'hybrid-cotton-seed-batch',
            'brand_name' => 'NxtAgri',
            'description' => 'Batch-tracked cotton seed pack.',
            'package_size' => '450g',
            'unit_price' => 850,
            'is_active' => true,
            'is_available' => true,
        ]);

        // Full catalogue page
        $res = $this->get(route('products.catalogue'));
        $res->assertOk();
        $res->assertSee('Hybrid Cotton Seed Batch');
        $res->assertSee('IT &amp; Technology Service', false);
        $res->assertSee('Packaging &amp; Paper Products', false);
        $res->assertSee(route('products.catalogue.download'), false);

        // Search & vertical filter
        $filtered = $this->get(route('products.catalogue', ['vertical' => 'it', 'q' => 'Firewall']));
        $filtered->assertOk();
        $filtered->assertSee('Firewall &amp; Network Security', false);
        $filtered->assertDontSee('Hybrid Cotton Seed Batch');

        // Branded PDF download verification
        $pdfRes = $this->get(route('products.catalogue.download'));
        $pdfRes->assertOk();
        $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $pdfRes->headers->get('Content-Disposition'));
        $bytes = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $bytes);
        $this->assertGreaterThan(1500, strlen($bytes));
        $this->assertStringContainsString('IT & Technology Service', $bytes);
        $this->assertStringContainsString('Agriculture & Agritech', $bytes);
        $this->assertStringContainsString('Packaging & Paper Products', $bytes);
        $this->assertStringContainsString('Hybrid Cotton Seed Batch', $bytes);
    }

    public function test_distributor_directory_separates_public_and_verified_and_protects_private_fields(): void
    {
        $verified = Distributor::create([
            'name' => 'Verified Owner', 'business_name' => 'Alpha Contracted Agro',
            'license_number' => 'LIC-V1', 'district' => 'Rajkot', 'state' => 'Gujarat',
            'taluka' => 'Rajkot', 'city' => 'Rajkot', 'address' => 'Yard 1', 'pincode' => '360001',
            'phone' => '9800001111', 'is_active' => true, 'is_verified' => true,
            'source_type' => Distributor::SOURCE_INTERNAL,
            'verification_status' => Distributor::STATUS_VERIFIED,
            'contract_reference' => 'SECRET-CONTRACT-999',
            'contract_valid_from' => now()->subMonth()->toDateString(),
            'contract_valid_until' => now()->addMonths(6)->toDateString(),
            'internal_notes' => 'CONFIDENTIAL-ADMIN-NOTE-888',
            'contact_public' => true,
        ]);

        Distributor::create([
            'name' => 'Expired Owner', 'business_name' => 'Beta Expired Agro',
            'license_number' => 'LIC-E1', 'district' => 'Rajkot', 'state' => 'Gujarat',
            'taluka' => 'Rajkot', 'city' => 'Rajkot', 'address' => 'Yard 2', 'pincode' => '360002',
            'phone' => '9800002222', 'is_active' => true, 'is_verified' => true,
            'source_type' => Distributor::SOURCE_INTERNAL,
            'verification_status' => Distributor::STATUS_VERIFIED,
            'contract_reference' => 'OLD-CONTRACT-1',
            'contract_valid_from' => now()->subYear()->toDateString(),
            'contract_valid_until' => now()->subDay()->toDateString(),
            'contact_public' => false,
        ]);

        Distributor::create([
            'name' => 'Google Listing', 'business_name' => 'Gamma Google Store',
            'license_number' => 'N/A', 'district' => 'Surat', 'state' => 'Gujarat',
            'taluka' => 'Surat', 'city' => 'Surat', 'address' => 'Market Rd', 'pincode' => '395003',
            'phone' => '9800003333', 'is_active' => true, 'is_verified' => true,
            'source_type' => Distributor::SOURCE_GOOGLE_PLACES,
            'verification_status' => Distributor::STATUS_VERIFIED,
            'contract_reference' => 'SHOULD-NOT-QUALIFY',
            'contract_valid_until' => now()->addYear()->toDateString(),
            'google_place_id' => 'ChIJ_EXAMPLE',
        ]);

        // Serialized model hides private fields
        $arr = $verified->toArray();
        $this->assertArrayNotHasKey('contract_reference', $arr);
        $this->assertArrayNotHasKey('internal_notes', $arr);

        // Public HTML hides private fields and respects contact_public = false
        $allRes = $this->get(route('distributors.index'));
        $allRes->assertOk();
        $allRes->assertSee('Alpha Contracted Agro');
        $allRes->assertSee('Beta Expired Agro');
        $allRes->assertSee('Gamma Google Store');
        $allRes->assertDontSee('SECRET-CONTRACT-999');
        $allRes->assertDontSee('CONFIDENTIAL-ADMIN-NOTE-888');
        $allRes->assertDontSee('9800002222');

        // Verified-only filter returns strictly Alpha (excludes expired Beta & Google Gamma)
        $verRes = $this->get(route('distributors.index', ['verified_only' => 1]));
        $verRes->assertOk();
        $verRes->assertSee('Alpha Contracted Agro');
        $verRes->assertDontSee('Beta Expired Agro');
        $verRes->assertDontSee('Gamma Google Store');

        // Google Places provider disabled by default
        $this->assertFalse(app(GooglePlacesDistributorProvider::class)->isEnabled());
    }

    public function test_admin_distributor_verification_controls_and_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $dist = Distributor::create([
            'name' => 'Pending Owner', 'business_name' => 'Delta Seeds',
            'license_number' => 'LIC-D1', 'district' => 'Anand', 'state' => 'Gujarat',
            'taluka' => 'Anand', 'address' => 'Station Rd', 'pincode' => '388001',
            'phone' => '9800004444', 'is_active' => true, 'is_verified' => false,
            'source_type' => Distributor::SOURCE_INTERNAL,
            'verification_status' => Distributor::STATUS_PENDING,
        ]);

        // Non-admin blocked (403)
        $this->actingAs($farmer)->post(route('admin.distributors.verification', $dist), [
            'action' => 'approve',
            'contract_reference' => 'CNT-100',
            'contract_valid_until' => now()->addMonths(6)->toDateString(),
            'reason' => 'Unauthorized attempt',
        ])->assertStatus(403);

        // Admin cannot approve expired contract
        $this->actingAs($admin)->post(route('admin.distributors.verification', $dist), [
            'action' => 'approve',
            'contract_reference' => 'CNT-EXP',
            'contract_valid_until' => now()->subDay()->toDateString(),
            'reason' => 'Expired contract test',
        ])->assertSessionHasErrors('contract_valid_until');

        // Admin approves with active contract
        $this->actingAs($admin)->post(route('admin.distributors.verification', $dist), [
            'action' => 'approve',
            'contract_reference' => 'CNT-ACTIVE-1',
            'contract_valid_from' => now()->toDateString(),
            'contract_valid_until' => now()->addYear()->toDateString(),
            'reason' => 'Contract verified',
        ])->assertRedirect(route('admin.distributors'));
        $this->assertTrue($dist->fresh()->isNxtPersonVerified());

        // Admin suspends and restores
        $this->actingAs($admin)->post(route('admin.distributors.verification', $dist), [
            'action' => 'suspend',
            'reason' => 'Compliance review',
        ])->assertRedirect(route('admin.distributors'));
        $this->assertFalse($dist->fresh()->isNxtPersonVerified());

        $this->actingAs($admin)->post(route('admin.distributors.verification', $dist), [
            'action' => 'restore',
            'reason' => 'Review cleared',
        ])->assertRedirect(route('admin.distributors'));
        $this->assertTrue($dist->fresh()->isNxtPersonVerified());

        $this->assertSame(3, DistributorVerificationLog::where('distributor_id', $dist->id)->count());

        // Audit rollback guard blocks migration down() while logs exist
        $migration = require database_path('migrations/2026_12_23_000001_add_verification_fields_to_distributors.php');
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }

    public function test_policies_compliance_centre_and_draft_protection(): void
    {
        $registry = app(PolicyRegistryService::class);
        $all = $registry->all();
        $this->assertCount(15, $all);

        $indexRes = $this->get(route('policies.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Draft — Pending Legal Approval');

        // Guest cannot see unapproved draft sections as legally effective
        foreach ($all as $policy) {
            $guestRes = $this->get(route('policies.show', $policy['slug']));
            $guestRes->assertOk();
            $guestRes->assertSee('Under Legal Review');
            $guestRes->assertDontSee('INTERNAL ADMIN DRAFT PREVIEW');
        }

        // Admin can preview internal drafts
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $adminRes = $this->actingAs($admin)->get(route('policies.show', 'terms-and-conditions'));
        $adminRes->assertOk();
        $adminRes->assertSee('INTERNAL ADMIN DRAFT PREVIEW');
        $adminRes->assertSee('Table of Contents');

        // Unknown policy returns 404
        $this->get(route('policies.show', 'non-existent-policy'))->assertNotFound();

        // Homepage footer links to Policies & Compliance
        $homeRes = $this->get(route('home'))->assertOk();
        $homeRes->assertSee(route('policies.index'), false);
    }
}
