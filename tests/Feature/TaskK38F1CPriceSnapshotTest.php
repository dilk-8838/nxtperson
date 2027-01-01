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

class TaskK38F1CPriceSnapshotTest extends TestCase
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
            'name' => 'F1C Org',
            'slug' => 'f1c-org',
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
            'name' => 'F1C Mfg',
            'slug' => 'f1c-mfg',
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
            'brand_name' => 'F1C',
            'slug' => "f1c-prod-{$n}",
            'unit' => 'bag',
            'unit_price' => $price,
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'F1C test product.',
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

    public function test_01_add_to_cart_stores_integer_paise_snapshot_and_unchanged_checks_out(): void
    {
        $product = $this->makeProduct(123.45);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 2])
            ->assertSessionHas('success');

        $item = FarmerCartItem::firstOrFail();
        $this->assertSame(12345, $item->unit_price_snapshot_paise);
        $this->assertNotNull($item->price_snapshotted_at);
        $this->assertSame('unchanged', $item->priceChangeStatus());
        $this->assertFalse($item->requiresReconfirmation());

        $this->checkout()->assertRedirect(route('farmer.my-farm'));
        $this->assertDatabaseCount('purchase_orders', 1);
    }

    public function test_02_price_increase_requires_explicit_reconfirmation_and_displays_revised_total(): void
    {
        $product = $this->makeProduct(200.00, 'Rising Seed');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 2]);

        $product->update(['unit_price' => 250.00]);

        $cartRes = $this->actingAs($this->farmer)->get(route('farmer.cart'));
        $cartRes->assertOk();
        $cartRes->assertSee('₹200.00');
        $cartRes->assertSee('₹250.00');
        $cartRes->assertSee('₹525.00');
        $cartRes->assertSee(__('messages.farmer_app.price_increased_notice'));

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
            'unit_price' => 1.00,
        ])->assertRedirect(route('farmer.my-farm'));

        $po = PurchaseOrder::firstOrFail();
        $this->assertSame('250.00', number_format((float) $po->unit_price, 2, '.', ''));
        $this->assertSame('500.00', number_format((float) $po->subtotal, 2, '.', ''));
    }

    public function test_03_price_decrease_requires_explicit_reconfirmation(): void
    {
        $product = $this->makeProduct(300.00, 'Falling Seed');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 1]);

        $product->update(['unit_price' => 240.00]);
        $this->actingAs($this->farmer)->get(route('farmer.cart'))
            ->assertOk()
            ->assertSee(__('messages.farmer_app.price_decreased_notice'));

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
        ])->assertRedirect(route('farmer.my-farm'));

        $this->assertSame('240.00', number_format((float) PurchaseOrder::firstOrFail()->unit_price, 2, '.', ''));
    }

    public function test_04_legacy_cart_without_snapshot_requires_reconfirmation(): void
    {
        $product = $this->makeProduct(150.00, 'Legacy Item');
        FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_snapshot_paise' => null,
            'price_snapshotted_at' => null,
        ]);

        $this->actingAs($this->farmer)->get(route('farmer.cart'))
            ->assertOk()
            ->assertSee(__('messages.farmer_app.price_snapshot_missing_notice'));

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
        ])->assertRedirect(route('farmer.my-farm'));
        $this->assertDatabaseCount('purchase_orders', 1);
    }

    public function test_05_stale_token_after_price_or_quantity_change_is_rejected(): void
    {
        $product = $this->makeProduct(200.00, 'Stale Token Item');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 1]);
        $product->update(['unit_price' => 220.00]);

        $staleToken = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $product->update(['unit_price' => 260.00]);

        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $staleToken,
        ])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
    }

    public function test_06_mixed_cart_atomic_rejection_and_repeated_submission_no_duplicate_order(): void
    {
        $stable = $this->makeProduct(100.00, 'Stable Item');
        $changed = $this->makeProduct(200.00, 'Changed Item');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $stable), ['quantity' => 1]);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $changed), ['quantity' => 1]);
        $changed->update(['unit_price' => 230.00]);

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('Changed Item', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $stable->fresh()->stock_quantity, 2, '.', ''));

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());
        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
        ])->assertRedirect(route('farmer.my-farm'));
        $this->assertDatabaseCount('purchase_orders', 2);

        // Repeated submission creates zero duplicate orders
        $this->checkout([
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
        ])->assertRedirect(route('farmer.shop'));
        $this->assertDatabaseCount('purchase_orders', 2);
    }
}
