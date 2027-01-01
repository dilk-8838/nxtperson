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

class TaskK38F1BSupplierEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private Manufacturer $manufacturer;

    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo_mode' => false, 'app.env' => 'testing']);

        $this->farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'district' => 'Rajkot']);
        $this->manufacturer = Manufacturer::create([
            'name' => 'F1B Manufacturer',
            'slug' => 'f1b-manufacturer',
            'category' => 'seeds',
            'hq_location' => 'Anand, Gujarat',
            'is_verified' => true,
        ]);
        $this->category = ProductCategory::create(['name' => 'Seeds', 'slug' => 'seeds']);
    }

    private function makeOrg(string $status = SupplierOrganization::STATUS_APPROVED): SupplierOrganization
    {
        static $n = 1;
        $n++;

        return SupplierOrganization::create([
            'name' => "Org {$n}",
            'slug' => "org-{$n}",
            'category' => 'seeds',
            'authorized_representative_name' => "Rep {$n}",
            'contact_email' => "rep{$n}@example.invalid",
            'contact_phone' => '9876543210',
            'operating_address' => 'Anand',
            'district' => 'Anand',
            'state' => 'Gujarat',
            'pincode' => '388001',
            'verification_status' => $status,
            'verified_at' => $status === SupplierOrganization::STATUS_APPROVED ? now() : null,
        ]);
    }

    private function makeProduct(SupplierOrganization $org, string $name = 'Eligible Input'): Product
    {
        static $p = 1;
        $p++;

        return Product::create([
            'manufacturer_id' => $this->manufacturer->id,
            'supplier_organization_id' => $org->id,
            'category_slug' => $this->category->slug,
            'name' => $name,
            'brand_name' => 'F1B',
            'slug' => "f1b-prod-{$p}",
            'unit' => 'bag',
            'unit_price' => 200.00,
            'min_order_quantity' => 1,
            'stock_quantity' => 10,
            'description' => 'F1B test product.',
            'is_active' => true,
            'is_available' => true,
        ]);
    }

    private function addMember(SupplierOrganization $org, User $user, array $overrides = []): SupplierMember
    {
        return SupplierMember::create(array_merge([
            'supplier_organization_id' => $org->id,
            'user_id' => $user->id,
            'role_in_org' => SupplierMember::ROLE_OWNER,
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => true,
            'deactivated_at' => null,
        ], $overrides));
    }

    private function checkout(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Road, Rajkot',
            'payment_method' => 'cash_on_delivery',
        ]);
    }

    public function test_01_eligible_approved_org_with_single_active_primary_rep_succeeds(): void
    {
        $org = $this->makeOrg();
        $rep = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($org, $rep);
        $prod = $this->makeProduct($org);

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod->id, 'quantity' => 2, 'unit_price_snapshot_paise' => 20000, 'price_snapshotted_at' => now()]);
        $this->checkout()->assertRedirect(route('farmer.my-farm'));

        $po = PurchaseOrder::firstOrFail();
        $this->assertSame($rep->id, $po->seller_user_id);
    }

    public function test_02_unapproved_org_blocks_checkout_and_preserves_cart(): void
    {
        $org = $this->makeOrg(SupplierOrganization::STATUS_PENDING);
        $rep = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($org, $rep);
        $prod = $this->makeProduct($org, 'Pending Org Product');

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('Pending Org Product', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
    }

    public function test_03_ambiguous_multiple_active_primary_reps_blocks_checkout(): void
    {
        $org = $this->makeOrg();
        $rep1 = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $rep2 = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($org, $rep1);
        $this->addMember($org, $rep2);
        $prod = $this->makeProduct($org, 'Ambiguous Org Product');

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('multiple active primary representatives', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
    }

    public function test_04_inactive_or_offboarded_primary_rep_never_falls_back_to_other_member(): void
    {
        $org = $this->makeOrg();
        $offboarded = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $backup = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($org, $offboarded, ['status' => SupplierMember::STATUS_INACTIVE, 'deactivated_at' => now()]);
        $this->addMember($org, $backup, ['is_primary_contact' => false]);
        $prod = $this->makeProduct($org, 'Offboarded Primary Product');

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
    }

    public function test_05_suspended_or_wrong_role_primary_rep_blocks_checkout(): void
    {
        $org = $this->makeOrg();
        $suspended = User::factory()->create(['role' => 'supplier', 'status' => 'suspended']);
        $this->addMember($org, $suspended);
        $prod = $this->makeProduct($org, 'Suspended Rep Product');

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('purchase_orders', 0);

        FarmerCartItem::where('user_id', $this->farmer->id)->delete();
        $org2 = $this->makeOrg();
        $wrongRole = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $this->addMember($org2, $wrongRole);
        $prod2 = $this->makeProduct($org2, 'Wrong Role Rep Product');
        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $prod2->id, 'quantity' => 1]);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('Wrong Role Rep Product', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 1);
    }

    public function test_06_mixed_cart_atomic_rejection_preserves_cart_and_stock(): void
    {
        $goodOrg = $this->makeOrg();
        $goodRep = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($goodOrg, $goodRep);
        $goodProd = $this->makeProduct($goodOrg, 'Good Item');

        $badOrg = $this->makeOrg(SupplierOrganization::STATUS_REJECTED);
        $badRep = User::factory()->create(['role' => 'supplier', 'status' => 'active']);
        $this->addMember($badOrg, $badRep);
        $badProd = $this->makeProduct($badOrg, 'Bad Org Item');

        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $goodProd->id, 'quantity' => 2]);
        FarmerCartItem::create(['user_id' => $this->farmer->id, 'product_id' => $badProd->id, 'quantity' => 1]);

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertStringContainsString('Bad Org Item', implode(' ', session('errors')->get('cart')));
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('farmer_cart_items', 2);
        $this->assertSame('10.00', number_format((float) $goodProd->fresh()->stock_quantity, 2, '.', ''));
    }

    public function test_07_unauthorized_non_farmer_user_gets_403_on_direct_controller_and_route(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $this->actingAs($buyer)->get(route('farmer.shop'))->assertForbidden();

        // Direct controller call also enforces local farmer authorization
        $this->actingAs($buyer);
        $controller = new class extends \App\Http\Controllers\FarmerShopController
        {
            public function exposeFarmer(): User
            {
                return $this->getActiveFarmer();
            }
        };

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Farmer account required.');
        $controller->exposeFarmer();
    }
}
