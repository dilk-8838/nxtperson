<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FarmerCartItem;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK36BVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_k36b_security_headers_applied_safely_without_hsts_on_local_http(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_k36b_app_service_provider_avoids_direct_env_calls_in_boot(): void
    {
        $provider = (string) file_get_contents(app_path('Providers/AppServiceProvider.php'));
        $this->assertStringNotContainsString("env('VITE_HOT_FILE')", $provider);
        $this->assertStringNotContainsString("env('APP_FORCE_HTTPS'", $provider);
        $this->assertStringContainsString("config('app.vite_hot_file')", $provider);
        $this->assertStringContainsString("config('app.force_https'", $provider);
    }

    public function test_k36b_preflight_checks_ciphertext_sha256_and_finance_uses_strict_paise(): void
    {
        $preflight = (string) file_get_contents(app_path('Services/SqliteMigrationPreflightService.php'));
        $this->assertStringContainsString('ciphertext_sha256', $preflight);

        $finance = (string) file_get_contents(app_path('Services/FinancialReconciliationService.php'));
        $this->assertStringContainsString('sumUnsignedPaise', $finance);
        $this->assertStringNotContainsString("->sum('amount')) * 100", $finance);
        $this->assertStringNotContainsString('(float) $order->total_amount * 100', $finance);
    }

    public function test_k36b_checkout_rejects_unlinked_supplier_with_zero_writes(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'district' => 'Rajkot']);
        $supOrg = SupplierOrganization::create([
            'name' => 'Unlinked Org',
            'slug' => 'unlinked-org-'.uniqid(),
            'business_type' => 'dealer',
            'operating_address' => 'Test',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'authorized_representative_name' => 'None',
            'contact_email' => 'unlinked@example.test',
            'contact_phone' => '9876500199',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
        ]);
        $mfg = Manufacturer::create([
            'name' => 'Synth Mfg',
            'slug' => 'synth-mfg-'.uniqid(),
            'category' => 'seeds',
            'hq_location' => 'Anand',
        ]);
        $product = Product::create([
            'manufacturer_id' => $mfg->id,
            'supplier_organization_id' => $supOrg->id,
            'name' => 'Last Unit Seed Pack',
            'slug' => 'last-unit-'.uniqid(),
            'brand_name' => 'Synth',
            'category_slug' => 'seeds',
            'description' => 'Synthetic seed pack',
            'unit' => 'pack',
            'unit_price' => 500,
            'stock_quantity' => 1,
            'is_available' => true,
        ]);

        FarmerCartItem::create([
            'user_id' => $farmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Plot 1',
            'payment_method' => 'cash_on_delivery',
        ])->assertSessionHasErrors('cart');

        $this->assertSame(1.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame(0, \App\Models\PurchaseOrder::where('product_id', $product->id)->count());
    }
}
