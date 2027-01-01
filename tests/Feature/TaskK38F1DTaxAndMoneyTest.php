<?php

namespace Tests\Feature;

use App\Models\FarmerCartItem;
use App\Models\Invoice;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\GstService;
use App\Services\PurchaseOrderLifecycleService;
use Database\Seeders\ManualTestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaskK38F1DTaxAndMoneyTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private SupplierOrganization $org;

    private Manufacturer $manufacturer;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo_mode' => false, 'app.env' => 'testing']);

        $this->farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'district' => 'Rajkot']);
        $rep = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->org = SupplierOrganization::create([
            'name' => 'F1D Org',
            'slug' => 'f1d-org',
            'category' => 'seeds',
            'authorized_representative_name' => $rep->name,
            'contact_email' => $rep->email,
            'contact_phone' => '9876543210',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);
        SupplierMember::create([
            'supplier_organization_id' => $this->org->id,
            'user_id' => $rep->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);
        $this->manufacturer = Manufacturer::create([
            'name' => 'F1D Mfg',
            'slug' => 'f1d-mfg',
            'category' => 'seeds',
            'hq_location' => 'Anand, Gujarat',
            'is_verified' => true,
        ]);
        $this->category = ProductCategory::create(['name' => 'Seeds', 'slug' => 'seeds']);
    }

    private function makeProduct(float $price = 250.50, string $name = 'Snapshot Input'): Product
    {
        static $n = 1;
        $n++;

        return Product::create([
            'manufacturer_id' => $this->manufacturer->id,
            'supplier_organization_id' => $this->org->id,
            'category_slug' => $this->category->slug,
            'name' => $name,
            'brand_name' => 'F1D',
            'slug' => "f1d-prod-{$n}",
            'unit' => 'bag',
            'unit_price' => $price,
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'F1D test product.',
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function checkout(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), array_merge([
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ], $extra));
    }

    private function addToCart(Product $product, int $quantity): void
    {
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => $quantity])->assertSessionHas('success');
    }

    public function test_01_each_line_uses_its_own_rate_and_cart_orders_and_invoice_agree(): void
    {
        $this->farmer->update(['state' => 'gujarat ']);
        $seed = $this->makeProduct(100.00, 'Zero Seed');
        $fertilizer = $this->makeProduct(123.45, 'Five Fertilizer');
        $fertilizer->update(['category_slug' => 'fertilizers']);
        $pesticide = $this->makeProduct(333.33, 'Eighteen Pesticide');
        $pesticide->update(['category_slug' => 'crop-protection']);
        $this->addToCart($seed, 1);
        $this->addToCart($fertilizer, 3);
        $this->addToCart($pesticide, 1);

        // 0 + 2 x round(370.35 x 2.5%) + 2 x round(333.33 x 9%) = 0 + 18.52 + 60.00
        $this->actingAs($this->farmer)->get(route('farmer.cart'))->assertOk()
            ->assertSee('GST 5%')->assertSee('GST 18%')->assertSee('₹803.68')->assertSee('₹78.52')->assertSee('₹882.20')
            ->assertDontSee('Estimated Agri GST');

        $this->checkout()->assertRedirect(route('farmer.my-farm'));
        $orders = PurchaseOrder::orderBy('id')->get();
        $this->assertSame(['0.00', '18.52', '60.00'], $orders->pluck('tax_amount')->all());
        $this->assertSame(['100.00', '388.87', '393.33'], $orders->pluck('total_amount')->all());
        $this->assertSame(['1209', '3105', '3808'], $orders->pluck('hsn_code')->all());
        $this->assertSame([0, 500, 1800], $orders->pluck('gst_rate_bps')->all());
        $this->assertSame(['intra'], $orders->pluck('gst_supply_type')->unique()->all());

        $this->org->update(['gst_number' => '24ABCDE1234F1Z5']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->post(route('orders.invoice.generate', $orders[2]->id))->assertRedirect();
        $invoice = Invoice::firstOrFail();
        $this->assertSame('393.33', $invoice->total_amount);
        $this->assertSame('18.00', $invoice->tax_rate_percent);
        $this->actingAs($admin)->get(route('invoices.print', $invoice->id))->assertOk()
            ->assertSee('Tax Invoice')->assertSee('3808')->assertSee('CGST @ 9%')->assertSee('SGST @ 9%')->assertSee('₹30.00')
            ->assertSee('24ABCDE1234F1Z5');
    }

    public function test_02_rounding_and_supply_type_rules(): void
    {
        $gst = app(GstService::class);

        $this->assertSame(2, $gst->taxPaise(30, 500, GstService::SUPPLY_INTRA_STATE));
        $this->assertSame(2, $gst->taxPaise(30, 500, GstService::SUPPLY_INTER_STATE));
        $this->assertSame(0, $gst->taxPaise(9, 500, GstService::SUPPLY_INTER_STATE));
        $this->assertSame(1, $gst->taxPaise(10, 500, GstService::SUPPLY_INTER_STATE));
        $this->assertSame(180000000000, $gst->taxPaise(1000000000000, 1800, null));
        $this->assertSame('inter', $gst->supplyType('Gujarat', 'Rajasthan'));
        $this->assertNull($gst->supplyType('Gujarat', null));
        $this->assertSame('-0.05', GstService::formatPaise(-5));
        $this->assertSame('1234.50', GstService::formatPaise(123450));
    }

    public function test_03_admin_classification_overrides_category_and_requires_both_fields(): void
    {
        $product = $this->makeProduct(200.00, 'Neem Bio-Pesticide');
        $product->update(['category_slug' => 'crop-protection']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $form = ['name' => $product->name, 'manufacturer_id' => $this->manufacturer->id, 'category_slug' => 'crop-protection', 'description' => 'd', 'is_active' => 1];

        $this->actingAs($admin)->put(route('admin.products.update', $product), $form + ['hsn_code' => '3808'])->assertSessionHasErrors('gst_rate_bps');
        $this->actingAs($admin)->put(route('admin.products.update', $product), $form + ['hsn_code' => '3808', 'gst_rate_bps' => 1200])->assertSessionHasErrors('gst_rate_bps');
        $this->actingAs($admin)->put(route('admin.products.update', $product), $form + ['hsn_code' => '3808', 'gst_rate_bps' => 500])->assertSessionHasNoErrors();

        $this->assertSame(500, app(GstService::class)->classify($product->fresh())['rate_bps']);
        $this->actingAs($admin)->get(route('admin.products'))->assertOk()->assertSee('name="gst_rate_bps"', false);
    }

    public function test_04_unclassified_product_blocks_whole_checkout(): void
    {
        ProductCategory::create(['name' => 'Other', 'slug' => 'other']);
        $known = $this->makeProduct(100.00, 'Known');
        $unknown = $this->makeProduct(100.00, 'Unknown Rate');
        $unknown->update(['category_slug' => 'other']);
        $this->addToCart($known, 1);
        $this->addToCart($unknown, 1);

        $this->actingAs($this->farmer)->get(route('farmer.cart'))->assertOk()->assertSee('GST rate has not been set');
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('Unknown Rate', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
    }

    public function test_05_rate_change_after_review_rejects_stale_cart(): void
    {
        $product = $this->makeProduct(100.00, 'Rate Change');
        $this->addToCart($product, 1);
        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $product->update(['hsn_code' => '3808', 'gst_rate_bps' => 1800]);

        $this->checkout(['cart_confirmation_token' => $token])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_06_production_refuses_taxable_transactions_until_approval_is_recorded(): void
    {
        $gst = app(GstService::class);
        $this->app['env'] = 'production';

        foreach ([[false, null], [true, null], [true, ' '], [false, 'CA letter']] as [$approved, $reference]) {
            config(['tax.approved' => $approved, 'tax.approval_reference' => $reference]);
            $this->assertFalse($gst->transactionsAllowed());
        }
        config(['tax.approved' => true, 'tax.approval_reference' => 'CA letter dated 1 Jan 2027']);
        $this->assertTrue($gst->transactionsAllowed());

        config(['tax.approved' => false]);
        $this->expectException(ValidationException::class);
        $gst->assertTransactionsAllowed('cart');
    }

    public function test_07_direct_product_order_ignores_browser_tax(): void
    {
        $product = $this->makeProduct(100.00, 'Bulk Fertilizer');
        $product->update(['category_slug' => 'fertilizers']);
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active', 'state' => 'Rajasthan']);

        $order = app(PurchaseOrderLifecycleService::class)->createDirectOrder($buyer, [
            'seller_user_id' => $this->org->supplierMembers()->first()->user_id,
            'seller_type' => 'supplier',
            'supplier_organization_id' => $this->org->id,
            'delivery_address' => 'Jaipur',
            'delivery_district' => 'Jaipur',
            'tax_amount' => 0.01,
        ], [[
            'item_type' => 'supplier_product', 'product_id' => $product->id, 'item_description' => $product->name,
            'ordered_quantity' => 2, 'unit' => 'bag', 'declared_net_weight_per_unit_kg' => 50, 'unit_price' => 100,
        ]]);

        $this->assertSame('10.00', $order->tax_amount);
        $this->assertSame('210.00', $order->total_amount);
        $this->assertSame('inter', $order->gst_supply_type);
    }

    public function test_08_farmer_sees_own_purchases_and_every_listed_order_opens(): void
    {
        $this->addToCart($this->makeProduct(100.00, 'Listed Purchase'), 1);
        $this->checkout()->assertRedirect(route('farmer.my-farm'));
        $mine = PurchaseOrder::firstOrFail();

        // An order belonging to an organization is not listed just because this user's id is on it
        $foreign = $mine->replicate();
        $foreign->forceFill(['po_number' => 'PO-FOREIGN-1', 'buyer_id' => User::factory()->create(['role' => 'buyer'])->id, 'seller_user_id' => $this->farmer->id])->save();

        $this->actingAs($this->farmer)->get(route('orders.index'))->assertOk()->assertSee($mine->po_number)->assertDontSee('PO-FOREIGN-1');
        $this->actingAs($this->farmer)->get(route('orders.show', $mine))->assertOk();
    }

    public function test_09_manual_testing_data_is_usable_and_refuses_production(): void
    {
        $this->seed(ManualTestingSeeder::class);
        $farmer = User::where('email', 'suresh.patel@demo.nxtperson.farm')->firstOrFail();
        $this->actingAs($farmer)->post(route('farmer.cart.add', Product::where('name', 'like', 'NeemAzal%')->firstOrFail()))->assertSessionHas('success');
        $this->actingAs($farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Rajkot', 'payment_method' => 'cash_on_delivery', 'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->where('user_id', $farmer->id)->get()),
        ])->assertSessionHasNoErrors()->assertRedirect(route('farmer.my-farm'));

        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new ManualTestingSeeder)->run();
    }
}
