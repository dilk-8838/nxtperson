<?php

namespace Tests\Feature;

use App\Models\CommunityPost;
use App\Models\Crop;
use App\Models\FarmerCartItem;
use App\Models\FarmerProfile;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\User;
use Database\Seeders\FarmerExperienceSeeder;
use Database\Seeders\ProductsAndDistributorsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerAppExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;

    protected FarmerProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->farmer = User::firstOrCreate(
            ['email' => 'suresh.patel@demo.nxtperson.farm'],
            [
                'name' => 'Suresh Patel',
                'phone' => '9876543210',
                'role' => 'farmer',
                'status' => 'active',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'password' => bcrypt('demo1234'),
            ]
        );

        $this->seed(ProductsAndDistributorsSeeder::class);
        $this->seed(FarmerExperienceSeeder::class);

        $this->profile = FarmerProfile::firstOrCreate(
            ['user_id' => $this->farmer->id],
            [
                'farm_name' => 'Patel Agro Farms',
                'village' => 'Gondal',
                'taluka' => 'Gondal',
                'district' => 'Rajkot',
                'total_acreage' => 12.5,
                'cultivated_acreage' => 12.5,
                'soil_type' => 'Medium Black Cotton',
                'irrigation_type' => 'drip',
                'crops_cultivated' => ['cotton', 'chilli', 'groundnut'],
                'verification_status' => 'verified',
            ]
        );
    }

    /**
     * 1. Farmer Home Dashboard renders personalized data.
     */
    public function test_farmer_home_dashboard_loads_with_crops_and_actions(): void
    {
        $response = $this->actingAs($this->farmer)->get(route('farmer.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Suresh Patel');
        $response->assertSee('Gondal');
        $response->assertSee('My Crops');
        $response->assertSee('Krishi Charcha');
        $response->assertSee('Agri Shop');
    }

    /**
     * 2. Crop selection screen displays 20+ crops and persists preferences.
     */
    public function test_crop_selection_screen_and_preference_persistence(): void
    {
        $response = $this->actingAs($this->farmer)->get(route('farmer.crops.select'));
        $response->assertStatus(200);
        $response->assertSee('Cotton');
        $response->assertSee('Chilli');
        $response->assertSee('Cumin');

        // Update selected crops
        $newCrops = ['cotton', 'cumin', 'groundnut', 'wheat'];
        $updateResponse = $this->actingAs($this->farmer)->post(route('farmer.crops.update'), [
            'crops' => $newCrops,
        ]);

        $updateResponse->assertRedirect(route('farmer.dashboard'));

        $this->profile->refresh();
        $this->assertEquals($newCrops, $this->profile->crops_cultivated);
    }

    /**
     * 3. Crop selection requires at least one crop.
     */
    public function test_crop_selection_validation_requires_crops(): void
    {
        $response = $this->actingAs($this->farmer)->post(route('farmer.crops.update'), [
            'crops' => [],
        ]);

        $response->assertSessionHasErrors('crops');
    }

    /**
     * 4. Krishi Charcha discussion creation and feeds.
     */
    public function test_farmer_can_create_community_discussion(): void
    {
        $response = $this->actingAs($this->farmer)->post(route('farmer.charcha.store'), [
            'crop_slug' => 'chilli',
            'category' => 'pest_disease',
            'title' => 'Leaf curling in my chilli plot',
            'content' => 'Leaves are turning boat-shaped and yellowing on terminal buds. Please advise IPM spray schedule.',
            'language' => 'en',
        ]);

        $post = CommunityPost::where('title', 'Leaf curling in my chilli plot')->first();
        $this->assertNotNull($post);
        $this->assertEquals($this->farmer->id, $post->user_id);
        $this->assertEquals('chilli', $post->crop_slug);

        $response->assertRedirect(route('farmer.charcha.show', $post));
    }

    /**
     * 5. Like and comment on Krishi Charcha post.
     */
    public function test_farmer_can_like_and_comment_on_discussion(): void
    {
        $post = CommunityPost::create([
            'user_id' => $this->farmer->id,
            'crop_slug' => 'chilli',
            'category' => 'crop_care',
            'title' => 'Fresh post for test',
            'content' => 'Test discussion body content.',
            'likes_count' => 0,
            'comments_count' => 0,
            'status' => 'published',
        ]);

        $initialLikes = $post->likes_count;

        // Like post
        $likeResponse = $this->actingAs($this->farmer)->post(route('farmer.charcha.like', $post));
        $post->refresh();
        $this->assertEquals(1, $post->likes_count);

        // Comment on post
        $commentResponse = $this->actingAs($this->farmer)->post(route('farmer.charcha.comment', $post), [
            'content' => 'Spraying neem oil 1500 ppm in early morning gave good results on our field.',
        ]);

        $commentResponse->assertRedirect(route('farmer.charcha.show', $post));
        $this->assertDatabaseHas('community_comments', [
            'post_id' => $post->id,
            'user_id' => $this->farmer->id,
        ]);
    }

    /**
     * 6. Crop Info Knowledge Hub loads guide and expert videos.
     */
    public function test_crop_info_hub_renders_agronomy_guide_and_mandi(): void
    {
        $response = $this->actingAs($this->farmer)->get(route('farmer.crop-info', ['crop' => 'cotton']));

        $response->assertStatus(200);
        $response->assertSee('Cotton');
        $response->assertSee('Regur');
        $response->assertSee('Agronomy Guide');
        $response->assertSee('Mandi Benchmark');
    }

    /**
     * 7. Agri Advisory diagnosis workflow.
     */
    public function test_farmer_can_submit_crop_advisory(): void
    {
        $response = $this->actingAs($this->farmer)->post(route('farmer.advisory.store'), [
            'crop_slug' => 'cotton',
            'symptom_key' => 'bollworm',
            'issue_description' => 'Rosette flowers and small caterpillars inside cotton squares.',
        ]);

        $response->assertRedirect(route('farmer.advisory'));
        $this->assertDatabaseHas('advisories', [
            'farmer_phone' => $this->farmer->phone,
            'crop_slug' => 'cotton',
            'symptom_key' => 'bollworm',
        ]);
    }

    /**
     * 8. Agri Shop browsing, store discovery and Cart operations.
     */
    public function test_agri_shop_cart_and_checkout_workflow(): void
    {
        // View Shop
        $shopResponse = $this->actingAs($this->farmer)->get(route('farmer.shop'));
        $shopResponse->assertStatus(200);
        $shopResponse->assertSee('Gujarat Agro Center');

        // Add Product to Cart
        $product = Product::where('is_active', true)->first();
        $this->assertNotNull($product);
        if (! $product->supplierOrganization?->supplierMembers()->exists()) {
            $shopSupplier = User::factory()->create(['role' => 'supplier', 'district' => 'Rajkot']);
            $shopOrg = \App\Models\SupplierOrganization::create([
                'name' => 'Gujarat Agro Center Supplier',
                'slug' => 'gac-supplier-'.rand(100, 999),
                'business_type' => 'dealer',
                'operating_address' => 'Gondal Road',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'authorized_representative_name' => $shopSupplier->name,
                'contact_email' => 'gac-supplier@test.in',
                'contact_phone' => '9876500121',
                'verification_status' => \App\Models\SupplierOrganization::STATUS_APPROVED,
            ]);
            \App\Models\SupplierMember::create([
                'supplier_organization_id' => $shopOrg->id,
                'user_id' => $shopSupplier->id,
                'role_in_org' => 'owner',
                'status' => 'active',
                'is_primary_contact' => true,
            ]);
            $product->update(['supplier_organization_id' => $shopOrg->id]);
        }

        if (! $product->hasAuthoritativePrice()) {
            $product->update(['unit_price' => 450.00]);
        }

        $addResponse = $this->actingAs($this->farmer)->post(route('farmer.cart.add', $product), [
            'quantity' => 2,
        ]);
        $addResponse->assertRedirect();

        $this->assertDatabaseHas('farmer_cart_items', [
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
        ]);

        // Checkout cart (FarmerExperienceSeeder creates a legacy cart row without a price snapshot)
        $token = FarmerCartItem::computeCartConfirmationToken(
            FarmerCartItem::with('product')->where('user_id', $this->farmer->id)->get()
        );
        $checkoutResponse = $this->actingAs($this->farmer)->post(route('farmer.cart.checkout'), [
            'delivery_address' => 'Gondal Farm Plot 4, Rajkot, Gujarat - 360311',
            'payment_method' => 'cash_on_delivery',
            'price_reconfirmation_accepted' => '1',
            'cart_confirmation_token' => $token,
        ]);

        $checkoutResponse->assertRedirect(route('farmer.my-farm'));

        // Cart should be empty
        $this->assertDatabaseMissing('farmer_cart_items', [
            'user_id' => $this->farmer->id,
            'product_id' => $product->id,
        ]);

        // Real PurchaseOrder should be created
        $this->assertDatabaseHas('purchase_orders', [
            'buyer_id' => $this->farmer->id,
            'product_id' => $product->id,
            'status' => PurchaseOrder::STATUS_CONFIRMED,
        ]);
    }

    /**
     * 9. My Farm profile and produce management.
     */
    public function test_my_farm_profile_view(): void
    {
        $response = $this->actingAs($this->farmer)->get(route('farmer.my-farm'));

        $response->assertStatus(200);
        $response->assertSee('Patel Agro Farms');
        $response->assertSee('12.5 Acres');
    }

    /**
     * 10. Language localization persists.
     */
    public function test_language_localization_and_gujarati_support(): void
    {
        $response = $this->get('/locale/gu');
        $response->assertRedirect();
        $this->assertEquals('gu', session('locale'));

        // Access dashboard in Gujarati
        $dashboardResponse = $this->withSession(['locale' => 'gu'])->get(route('farmer.dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('નમસ્તે');
        $dashboardResponse->assertSee('મારા પાક');
    }
}
