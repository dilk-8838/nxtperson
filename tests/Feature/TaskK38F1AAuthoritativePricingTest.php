<?php

namespace Tests\Feature;

use App\Models\FarmerCartItem;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskK38F1AAuthoritativePricingTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private User $supplierUser;

    private SupplierOrganization $supplierOrg;

    private Manufacturer $manufacturer;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo_mode' => false, 'app.env' => 'testing']);

        $this->farmer = User::factory()->create([
            'role' => 'farmer',
            'status' => 'active',
            'district' => 'Rajkot',
        ]);

        $this->supplierUser = User::factory()->create([
            'role' => 'supplier',
            'status' => 'active',
            'district' => 'Anand',
        ]);

        $this->supplierOrg = SupplierOrganization::create([
            'name' => 'Test Inputs Org',
            'slug' => 'test-inputs-org',
            'category' => 'seeds',
            'authorized_representative_name' => $this->supplierUser->name,
            'contact_email' => $this->supplierUser->email,
            'contact_phone' => '9876543210',
            'operating_address' => 'GIDC Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'verification_status' => SupplierOrganization::STATUS_APPROVED,
            'verified_at' => now(),
        ]);

        SupplierMember::create([
            'supplier_organization_id' => $this->supplierOrg->id,
            'user_id' => $this->supplierUser->id,
            'role_in_org' => 'owner',
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
        ]);

        $this->manufacturer = Manufacturer::create([
            'name' => 'Test Manufacturer',
            'slug' => 'test-manufacturer',
            'category' => 'seeds',
            'hq_location' => 'Anand, Gujarat',
            'is_verified' => true,
        ]);

        $this->category = ProductCategory::create([
            'name' => 'Seeds',
            'slug' => 'seeds',
        ]);
    }

    private function makeProduct(array $overrides = []): Product
    {
        static $seq = 1;
        $seq++;

        return Product::create(array_merge([
            'manufacturer_id' => $this->manufacturer->id,
            'supplier_organization_id' => $this->supplierOrg->id,
            'category_slug' => $this->category->slug,
            'name' => "Test Product {$seq}",
            'brand_name' => 'TestBrand',
            'slug' => "test-product-{$seq}",
            'unit' => 'bag',
            'unit_price' => 250.50,
            'min_order_quantity' => 1,
            'stock_quantity' => 20,
            'price_guide' => null,
            'description' => 'Test product description.',
            'is_active' => true,
            'is_available' => true,
        ], $overrides));
    }

    public function test_01_missing_authoritative_price_is_null_and_unavailable(): void
    {
        $product = $this->makeProduct(['unit_price' => null]);

        $this->assertNull($product->unit_price);
        $this->assertFalse($product->hasAuthoritativePrice());

        $response = $this->actingAs($this->farmer)->get(route('farmer.shop.product', $product));
        $response->assertOk();
        $response->assertSee(__('messages.farmer_app.price_on_request'));
        $response->assertDontSee('₹450');
        $response->assertDontSee('₹0');
    }

    public function test_02_zero_authoritative_price_is_treated_as_unavailable(): void
    {
        $product = $this->makeProduct(['unit_price' => 0]);

        $this->assertNull($product->unit_price);
        $this->assertFalse($product->hasAuthoritativePrice());
    }

    public function test_03_negative_authoritative_price_is_treated_as_unavailable(): void
    {
        $product = $this->makeProduct(['unit_price' => -99.50]);

        $this->assertNull($product->unit_price);
        $this->assertFalse($product->hasAuthoritativePrice());
    }

    public function test_04_descriptive_price_guide_with_number_is_never_binding(): void
    {
        $product = $this->makeProduct([
            'unit_price' => null,
            'price_guide' => 'Indicative ₹780 per bag depending on season',
        ]);

        $this->assertNull($product->unit_price);
        $this->assertFalse($product->hasAuthoritativePrice());
        $this->assertSame('Indicative ₹780 per bag depending on season', $product->price_guide);
    }

    public function test_05_price_range_in_price_guide_is_never_binding(): void
    {
        $product = $this->makeProduct([
            'unit_price' => null,
            'price_guide' => '₹400-500 approx.',
        ]);

        $this->assertNull($product->unit_price);
        $this->assertFalse($product->hasAuthoritativePrice());
    }

    public function test_06_direct_add_to_cart_rejects_missing_price(): void
    {
        $product = $this->makeProduct(['unit_price' => null, 'price_guide' => '₹400-500']);

        $response = $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), [
            'quantity' => 2,
        ]);

        $response->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('farmer_cart_items', 0);
    }

    public function test_07_direct_checkout_rejects_missing_price_and_creates_nothing(): void
    {
        $product = $this->makeProduct(['unit_price' => null, 'stock_quantity' => 10]);
        FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ]);

        $response->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
        $this->assertSame('10.00', number_format((float) $product->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_08_existing_cart_item_whose_price_becomes_unavailable_blocks_checkout(): void
    {
        $product = $this->makeProduct(['unit_price' => 300.00, 'stock_quantity' => 10]);
        FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $product->update(['unit_price' => null]);

        $response = $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ]);

        $response->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
        $this->assertSame('10.00', number_format((float) $product->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_09_mixed_cart_preserves_entire_cart_and_creates_no_partial_orders(): void
    {
        $validProduct = $this->makeProduct(['name' => 'Valid Seed', 'unit_price' => 200.00, 'stock_quantity' => 10]);
        $invalidProduct = $this->makeProduct(['name' => 'Unpriced Seed', 'unit_price' => null, 'stock_quantity' => 10]);

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $validProduct->id, 'quantity' => 2]);
        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $invalidProduct->id, 'quantity' => 1]);

        $response = $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ]);

        $response->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $validProduct->fresh()->stock_quantity, 2, '.', ''));
        $this->assertSame('10.00', number_format((float) $invalidProduct->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_10_client_submitted_fabricated_price_is_ignored(): void
    {
        $unpriced = $this->makeProduct(['unit_price' => null]);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $unpriced), [
            'quantity' => 1,
            'unit_price' => 999.00,
            'price' => 999.00,
        ])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('farmer_cart_items', 0);

        $priced = $this->makeProduct(['unit_price' => 320.00, 'stock_quantity' => 10]);
        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $priced->id, 'quantity' => 1, 'unit_price_snapshot_paise' => 32000, 'price_snapshotted_at' => now()]);
        $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
            'unit_price' => 1.00,
            'total_amount' => 1.00,
        ])->assertRedirect(route('farmer.my-farm'));

        $po = PurchaseOrder::firstOrFail();
        $this->assertSame('320.00', number_format((float) $po->unit_price, 2, '.', ''));
    }

    public function test_11_legitimate_stored_price_450_works_for_display_cart_and_checkout(): void
    {
        $product = $this->makeProduct(['unit_price' => 450.00, 'stock_quantity' => 10]);

        $this->assertTrue($product->hasAuthoritativePrice());
        $this->assertSame(450.0, (float) $product->unit_price);

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 2])
            ->assertSessionHas('success');

        $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect(route('farmer.my-farm'));

        $po = PurchaseOrder::firstOrFail();
        $this->assertSame('450.00', number_format((float) $po->unit_price, 2, '.', ''));
        $this->assertSame('900.00', number_format((float) $po->subtotal, 2, '.', ''));
    }

    public function test_12_valid_positive_decimal_price_works_and_supplier_can_create_unpriced_product(): void
    {
        $product = $this->makeProduct(['unit_price' => 123.45, 'stock_quantity' => 5]);
        $this->assertTrue($product->hasAuthoritativePrice());
        $this->assertSame('123.45', number_format((float) $product->unit_price, 2, '.', ''));

        $this->actingAs($this->supplierUser)->post(route('supplier.products.store'), [
            'name' => 'Quote Only Bio Input',
            'category_slug' => $this->category->slug,
            'manufacturer_id' => $this->manufacturer->id,
            'unit' => 'bag',
            'unit_price' => '',
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'Sold via quote on request.',
        ])->assertRedirect(route('supplier.products.index'));

        $created = Product::where('name', 'Quote Only Bio Input')->firstOrFail();
        $this->assertNull($created->unit_price);
        $this->assertFalse($created->hasAuthoritativePrice());

        // Malformed / negative prices rejected
        $this->actingAs($this->supplierUser)->post(route('supplier.products.store'), [
            'name' => 'Negative Price Product',
            'category_slug' => $this->category->slug,
            'manufacturer_id' => $this->manufacturer->id,
            'unit' => 'bag',
            'unit_price' => -50,
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'Invalid price.',
        ])->assertSessionHasErrors('unit_price');

        // Sub-paisa DB value formats to 0.00 and must be treated as unavailable
        $subPaisa = $this->makeProduct(['unit_price' => 0.004]);
        $this->assertNull($subPaisa->unit_price);
        $this->assertFalse($subPaisa->hasAuthoritativePrice());

        // >2 decimal places rejected on supplier create
        $this->actingAs($this->supplierUser)->post(route('supplier.products.store'), [
            'name' => 'Three Decimal Price',
            'category_slug' => $this->category->slug,
            'manufacturer_id' => $this->manufacturer->id,
            'unit' => 'bag',
            'unit_price' => 10.015,
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'Invalid precision.',
        ])->assertSessionHasErrors('unit_price');
    }

    public function test_13_decimal_display_uses_two_decimal_places_in_farmer_views(): void
    {
        foreach ([0.01, 123.45, 199.99, 450.00] as $price) {
            $product = $this->makeProduct(['unit_price' => $price, 'stock_quantity' => 10]);
            $expected = '₹'.number_format($price, 2);

            $this->actingAs($this->farmer)
                ->get(route('farmer.shop.product', $product))
                ->assertOk()
                ->assertSee($expected);
        }

        $cartProd = $this->makeProduct(['unit_price' => 123.45, 'stock_quantity' => 10]);
        FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $cartProd->id,
            'quantity' => 2,
        ]);

        $cartRes = $this->actingAs($this->farmer)->get(route('farmer.cart'));
        $cartRes->assertOk();
        $cartRes->assertSee('₹123.45');
        $cartRes->assertSee('₹246.90');
        // Seeds are zero-rated, so the total equals the subtotal
        $cartRes->assertSee('GST 0%');
        $cartRes->assertSee('₹0.00');
    }

    public function test_14_invalid_persisted_precision_and_non_finite_values_rejected(): void
    {
        $product = new Product;

        foreach (['0.004', '0.005', '0.009', '10.015', '-1.00', '0', '0.00', 'abc', INF, -INF, NAN] as $invalid) {
            $this->assertNull(
                $product->getUnitPriceAttribute($invalid),
                'Expected invalid price '.var_export($invalid, true).' to return null.'
            );
        }

        $this->assertSame('0.01', $product->getUnitPriceAttribute('0.01'));
        $this->assertSame('123.45', $product->getUnitPriceAttribute('123.4500'));
        $this->assertSame('450.00', $product->getUnitPriceAttribute(450));
        $this->assertSame('450.00', $product->getUnitPriceAttribute('450.0'));
        $this->assertSame('450.00', $product->getUnitPriceAttribute('450.00'));
    }

    public function test_15_missing_product_in_cart_is_null_safe_and_blocks_checkout(): void
    {
        $validProduct = $this->makeProduct(['name' => 'Keep Me Product', 'unit_price' => 100.00, 'stock_quantity' => 10]);
        $validItem = FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $validProduct->id,
            'quantity' => 1,
        ]);
        $validItem->setRelation('product', $validProduct);

        $orphanItem = new FarmerCartItem([
            'user_id' => $this->farmer->id,
            'product_id' => 999999,
            'quantity' => 1,
        ]);
        $orphanItem->id = 999999;
        $orphanItem->setRelation('product', null);

        $rendered = view('farmer.cart', [
            'user' => $this->farmer,
            'cartItems' => collect([$validItem, $orphanItem]),
            'lineTotals' => collect(),
            'subtotalPaise' => 10000,
            'taxPaise' => 0,
            'hasUnpricedItems' => true,
            'errors' => new \Illuminate\Support\ViewErrorBag,
        ])->render();

        $this->assertStringContainsString('Keep Me Product', $rendered);
        $this->assertStringContainsString(__('messages.farmer_app.missing_product_cart'), $rendered);
        $this->assertStringContainsString('disabled', $rendered);
        $this->assertStringContainsString(route('farmer.cart.remove', $orphanItem), $rendered);
    }

    public function test_16_supplier_product_update_price_rules(): void
    {
        $product = $this->makeProduct(['unit_price' => 250.50, 'stock_quantity' => 10]);
        $base = [
            'name' => $product->name,
            'category_slug' => $this->category->slug,
            'unit' => 'bag',
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'Updated description.',
        ];

        // Omitted price preserves existing price
        $this->actingAs($this->supplierUser)
            ->put(route('supplier.products.update', $product), $base)
            ->assertRedirect(route('supplier.products.index'));
        $this->assertSame('250.50', $product->fresh()->unit_price);

        // Negative price rejected & preserves stored price
        $this->actingAs($this->supplierUser)
            ->put(route('supplier.products.update', $product), array_merge($base, ['unit_price' => -10]))
            ->assertSessionHasErrors('unit_price');
        $this->assertSame('250.50', $product->fresh()->unit_price);

        // Excessive decimal precision rejected & preserves stored price
        $this->actingAs($this->supplierUser)
            ->put(route('supplier.products.update', $product), array_merge($base, ['unit_price' => '12.345']))
            ->assertSessionHasErrors('unit_price');
        $this->assertSame('250.50', $product->fresh()->unit_price);

        // Valid decimal updates successfully
        $this->actingAs($this->supplierUser)
            ->put(route('supplier.products.update', $product), array_merge($base, ['unit_price' => '199.99']))
            ->assertRedirect(route('supplier.products.index'));
        $this->assertSame('199.99', $product->fresh()->unit_price);

        // Explicit blank clears existing price
        $this->actingAs($this->supplierUser)
            ->put(route('supplier.products.update', $product), array_merge($base, ['unit_price' => '']))
            ->assertRedirect(route('supplier.products.index'));
        $this->assertNull($product->fresh()->unit_price);
    }

    public function test_17_checkout_collects_all_cart_errors_without_hiding_unpriced_items(): void
    {
        $outOfStock = $this->makeProduct(['name' => 'No Stock Item', 'unit_price' => 100.00, 'stock_quantity' => 0, 'is_available' => false]);
        $unpriced = $this->makeProduct(['name' => 'Hidden Unpriced Item', 'unit_price' => null, 'stock_quantity' => 10]);

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $outOfStock->id, 'quantity' => 1]);
        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $unpriced->id, 'quantity' => 1]);

        $response = $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ]);

        $response->assertSessionHasErrors('cart');
        $errors = implode(' | ', session('errors')->get('cart'));
        $this->assertStringContainsString('No Stock Item', $errors);
        $this->assertStringContainsString('Hidden Unpriced Item', $errors);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
    }
}
