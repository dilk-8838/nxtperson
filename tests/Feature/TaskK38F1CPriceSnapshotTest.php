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

    public function test_07_legacy_null_snapshot_preserved_when_adding_more_units_and_requires_confirmation(): void
    {
        $product = $this->makeProduct(180.00, 'Legacy Add Item');
        $item = FarmerCartItem::create([
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_snapshot_paise' => null,
            'price_snapshotted_at' => null,
        ]);

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 1])
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertSame(2, $item->quantity);
        $this->assertNull($item->unit_price_snapshot_paise);
        $this->assertNull($item->price_snapshotted_at);

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
        $this->assertSame('10.00', number_format((float) $product->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_08_stale_token_rejected_when_quantity_changed_with_unchanged_prices(): void
    {
        $product = $this->makeProduct(200.00, 'Qty Drift Item');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 1]);
        $item = FarmerCartItem::firstOrFail();

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());

        $this->actingAs($this->farmer)->put(route('farmer.cart.update', $item), ['quantity' => 3])
            ->assertSessionHas('success');

        $this->checkout([
            'cart_confirmation_token' => $token,
        ])->assertSessionHasErrors('cart');

        $this->assertStringContainsString(
            __('messages.farmer_app.checkout_cart_changed'),
            implode(' ', session('errors')->get('cart'))
        );
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame('10.00', number_format((float) $product->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_09_stale_token_rejected_when_another_product_added_with_unchanged_prices(): void
    {
        $first = $this->makeProduct(120.00, 'First Cart Item');
        $second = $this->makeProduct(150.00, 'Second Cart Item');
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $first), ['quantity' => 1]);

        $token = FarmerCartItem::computeCartConfirmationToken(FarmerCartItem::with('product')->get());

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $second), ['quantity' => 2])
            ->assertSessionHas('success');

        $this->checkout([
            'cart_confirmation_token' => $token,
        ])->assertSessionHasErrors('cart');

        $this->assertStringContainsString(
            __('messages.farmer_app.checkout_cart_changed'),
            implode(' ', session('errors')->get('cart'))
        );
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $first->fresh()->stock_quantity, 2, '.', ''));
        $this->assertSame('10.00', number_format((float) $second->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_10_confirmation_token_payload_includes_user_id(): void
    {
        $product = $this->makeProduct(100.00, 'User Bound Item');
        $otherFarmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'district' => 'Rajkot']);

        $itemA = new FarmerCartItem([
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_snapshot_paise' => 10000,
        ]);
        $itemA->id = 1;
        $itemA->setRelation('product', $product);

        $itemB = new FarmerCartItem([
            'user_id' => $otherFarmer->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_snapshot_paise' => 10000,
        ]);
        $itemB->id = 1;
        $itemB->setRelation('product', $product);

        $this->assertNotSame(
            FarmerCartItem::computeCartConfirmationToken(collect([$itemA])),
            FarmerCartItem::computeCartConfirmationToken(collect([$itemB]))
        );
    }

    public function test_11_inactive_product_cannot_be_added_to_cart(): void
    {
        $product = $this->makeProduct(250.00, 'Inactive Seed');
        $product->update(['is_active' => false]);

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 1])
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('farmer_cart_items', 0);
    }

    public function test_12_product_deactivated_after_adding_blocks_entire_checkout_and_names_product(): void
    {
        $active = $this->makeProduct(100.00, 'Active Input');
        $deactivated = $this->makeProduct(220.00, 'Discontinued Input');

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $active), ['quantity' => 1]);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $deactivated), ['quantity' => 1]);

        $deactivated->update(['is_active' => false]);

        $this->checkout()->assertSessionHasErrors('cart');

        $errorMessage = implode(' ', session('errors')->get('cart'));
        $this->assertStringContainsString('Discontinued Input', $errorMessage);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $active->fresh()->stock_quantity, 2, '.', ''));
        $this->assertSame('10.00', number_format((float) $deactivated->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_13_exception_creating_second_order_rolls_back_first_order_stock_and_cart(): void
    {
        $first = $this->makeProduct(100.00, 'Rollback First');
        $second = $this->makeProduct(200.00, 'Rollback Second');

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $first), ['quantity' => 2]);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $second), ['quantity' => 3]);

        $createdCount = 0;
        PurchaseOrder::creating(function () use (&$createdCount): void {
            $createdCount++;
            if ($createdCount === 2) {
                throw new \RuntimeException('Simulated failure on second order');
            }
        });

        $this->checkout()->assertSessionHas('warning');

        $this->assertSame(2, $createdCount);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $first->fresh()->stock_quantity, 2, '.', ''));
        $this->assertSame('10.00', number_format((float) $second->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_14_supplier_minimum_order_quantity_is_enforced_at_add_update_and_checkout(): void
    {
        $product = $this->makeProduct(100.00, 'Minimum Five');
        $product->update(['min_order_quantity' => 5]);

        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), ['quantity' => 4])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('farmer_cart_items', 0);

        // Quick-add starts at the minimum, then adds one unit at a time
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product))->assertSessionHas('success');
        $item = FarmerCartItem::firstOrFail();
        $this->assertSame(5, $item->quantity);
        $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product))->assertSessionHas('success');
        $this->assertSame(6, $item->fresh()->quantity);

        $this->actingAs($this->farmer)->put(route('farmer.cart.update', $item), ['quantity' => 4])->assertSessionHasErrors('cart');
        $this->assertSame(6, $item->fresh()->quantity);

        // Supplier raises the minimum after the item was added
        $product->update(['min_order_quantity' => 7.5]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('minimum order for Minimum Five is 8', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);

        $product->update(['min_order_quantity' => 5]);
        $this->checkout()->assertRedirect(route('farmer.my-farm'));
        $this->assertDatabaseCount('purchase_orders', 1);

        $this->actingAs($this->farmer)->get(route('farmer.shop.product', $product->slug))
            ->assertOk()
            ->assertSee('min="5"', false);
    }
}
