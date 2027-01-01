<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK36ImplementationTest extends TestCase
{
    use RefreshDatabase;

    public function test_k36a_manifest_explicitly_includes_patched_package_lock(): void
    {
        $manifest = json_decode((string) file_get_contents(base_path('scripts/publication-manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertContains('package-lock.json', $manifest['include_paths']);

        $lock = json_decode((string) file_get_contents(base_path('package-lock.json')), true);
        $vite = (string) ($lock['packages']['node_modules/vite']['version'] ?? '0.0.0');
        $ws = (string) ($lock['packages']['node_modules/ws']['version'] ?? '0.0.0');
        $this->assertTrue(version_compare($vite, '8.3.7', '>='), "Expected vite >= 8.3.7, got {$vite}");
        $this->assertTrue(version_compare($ws, '8.23.0', '>='), "Expected ws >= 8.23.0, got {$ws}");
    }

    public function test_k36b_and_d_backend_hardening_guards_are_present(): void
    {
        $farmer = (string) file_get_contents(app_path('Http/Controllers/FarmerShopController.php'));
        $this->assertStringContainsString('SqliteSerializedWrite::run', $farmer);
        $this->assertStringNotContainsString('User::first()->id', $farmer);

        $policy = (string) file_get_contents(app_path('Http/Controllers/PolicyController.php'));
        $this->assertStringContainsString('isAdmin()', $policy);
        $this->assertStringNotContainsString("->role === 'admin'", $policy);

        $quote = (string) file_get_contents(app_path('Http/Controllers/QuotationController.php'));
        $this->assertStringContainsString('SupplierOrganization::STATUS_APPROVED', $quote);
        $this->assertStringContainsString('FpoOrganization::STATUS_APPROVED', $quote);

        $finance = (string) file_get_contents(app_path('Http/Controllers/FinanceEnterpriseController.php'));
        $this->assertStringContainsString("\$caSopApproved = (bool) config('tax.approved');", $finance);
        $this->assertStringNotContainsString("validated['ca_sop_approved']", $finance);

        $invoice = (string) file_get_contents(app_path('Http/Controllers/InvoiceController.php'));
        $this->assertStringContainsString('must be invoiced from a finalized, commercially accepted GRN', $invoice);
    }

    public function test_k36c_migrations_000001_and_000004_wrap_down_atomically(): void
    {
        $m1 = (string) file_get_contents(database_path('migrations/2026_12_29_000001_harden_organization_owner_recovery_audit.php'));
        $m4 = (string) file_get_contents(database_path('migrations/2026_12_29_000004_add_idempotency_to_refund_requests_table.php'));

        $this->assertStringContainsString('verifyPreservedObjects: false', $m1);
        $this->assertStringContainsString('verifyPreservedObjects: false', $m4);
        $this->assertStringContainsString('idempotency_payload_hash', $m4);
    }

    public function test_k36f_cf005_vertical_order_and_naming_consistent_across_locales_and_views(): void
    {
        $hi = require lang_path('hi/messages.php');
        $gu = require lang_path('gu/messages.php');
        $this->assertSame('कृषि और एग्रीटेक', $hi['nav']['agriculture']);
        $this->assertSame('पैकेजिंग और पेपर उत्पाद', $hi['nav']['food_packaging']);
        $this->assertSame('કૃષિ અને એગ્રીટેક', $gu['nav']['agriculture']);
        $this->assertSame('પેકેજિંગ અને પેપર ઉત્પાદનો', $gu['nav']['food_packaging']);

        $careers = $this->get('/careers');
        $careers->assertOk();
        $content = (string) $careers->getContent();
        $itPos = strpos($content, 'IT &amp; Technology Service');
        $agriPos = strpos($content, 'Agriculture &amp; Agritech');
        $packPos = strpos($content, 'Packaging &amp; Paper Products');
        $this->assertNotFalse($itPos);
        $this->assertNotFalse($agriPos);
        $this->assertNotFalse($packPos);
        $this->assertTrue($itPos < $agriPos && $agriPos < $packPos);

        $this->get('/services/food-packaging')->assertOk()->assertSee('Packaging &amp; Paper Products', false);
        $this->get('/products/food-packaging')->assertOk()->assertSee('Packaging &amp; Paper Products', false);
    }

    public function test_k36g_canonical_suppressed_on_localhost_and_emitted_on_https_origin(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $this->get('/about')->assertOk()->assertDontSee('rel="canonical"', false);

        config(['app.url' => 'https://www.nxtperson.com']);
        $this->get('/about')->assertOk()->assertSee('<link rel="canonical" href="https://www.nxtperson.com/about">', false);
    }

    public function test_k36e_and_h_elastic_rail_and_linkedin_contrast(): void
    {
        $this->get('/about')->assertOk()->assertSee('data-nxt-elastic-x', false);
        $this->get('/')->assertOk()->assertSee('text-[#60a5fa]', false);
    }
}
