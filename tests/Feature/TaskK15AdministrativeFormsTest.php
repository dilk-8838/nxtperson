<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TaskK15AdministrativeFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_users_escapes_quotes_via_data_confirm_attribute(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        User::factory()->create([
            'role' => 'farmer',
            'status' => 'active',
            'name' => "O'Brien's \"Test\"');alert(1)//",
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users'));
        $response->assertOk();
        $response->assertDontSee("onsubmit=\"return confirm('Change status of user", false);
        $response->assertSee('data-confirm="Change status of user', false);
    }

    public function test_admin_distributors_search_escapes_literal_wildcards(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        Distributor::create([
            'business_name' => 'Percent 100% Agro',
            'name' => 'Rajesh',
            'license_number' => 'LIC-PCT-1',
            'district' => 'Anand',
            'taluka' => 'Anand',
            'address' => 'Main Rd',
            'pincode' => '388001',
            'phone' => '9876543210',
            'is_active' => true,
        ]);
        Distributor::create([
            'business_name' => 'Normal Agro',
            'name' => 'Mahesh',
            'license_number' => 'LIC-NRM-1',
            'district' => 'Anand',
            'taluka' => 'Anand',
            'address' => 'Station Rd',
            'pincode' => '388001',
            'phone' => '9876543211',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.distributors', ['search' => '100%']));
        $response->assertOk();
        $response->assertSee('Percent 100% Agro');
        $response->assertDontSee('Normal Agro');
    }

    public function test_admin_products_search_respects_category_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $manufacturer = Manufacturer::create([
            'name' => 'Test Mfg',
            'slug' => 'test-mfg',
            'category' => 'seeds',
            'hq_location' => 'Anand, Gujarat',
            'is_verified' => true,
        ]);
        ProductCategory::create(['name' => 'Seeds', 'slug' => 'seeds']);
        ProductCategory::create(['name' => 'Fertilizers', 'slug' => 'fertilizers']);

        Product::create([
            'manufacturer_id' => $manufacturer->id,
            'category_slug' => 'seeds',
            'name' => 'Alpha Seed',
            'slug' => 'alpha-seed',
            'active_ingredient' => 'Hybrid',
            'description' => 'Seed desc',
            'is_active' => true,
        ]);
        Product::create([
            'manufacturer_id' => $manufacturer->id,
            'category_slug' => 'fertilizers',
            'name' => 'Alpha Fertilizer',
            'slug' => 'alpha-fert',
            'active_ingredient' => 'NPK',
            'description' => 'Fert desc',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.products', [
            'search' => 'Alpha',
            'category' => 'seeds',
        ]));
        $response->assertOk();
        $response->assertSee('Alpha Seed');
        $response->assertDontSee('Alpha Fertilizer');
    }

    public function test_password_change_clears_remember_token(): void
    {
        $user = User::factory()->create([
            'role' => 'farmer',
            'status' => 'active',
            'password' => Hash::make('old-password-123'),
            'remember_token' => 'stale-remember-token',
        ]);

        $this->actingAs($user)->post(route('profile.password'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->remember_token);
    }
}
