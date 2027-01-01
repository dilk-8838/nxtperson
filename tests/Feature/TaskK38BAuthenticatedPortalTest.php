<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\K38SyntheticAuthQaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class TaskK38BAuthenticatedPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_all_synthetic_roles_and_states_in_testing(): void
    {
        putenv('K38_CREDENTIAL_FILE=');
        $this->seed(K38SyntheticAuthQaSeeder::class);

        foreach (K38SyntheticAuthQaSeeder::fixtureDefinitions() as $def) {
            $user = User::query()->where('email', $def['email'])->first();
            $this->assertNotNull($user, "Missing fixture {$def['key']}");
            $this->assertSame($def['role'], $user->role);
            $this->assertSame($def['status'], $user->status);
        }

        // Verify org-scoped seeded accounts actually return HTTP 200 on their dashboards (not 403)
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);
        foreach (['supplier' => '/supplier/dashboard', 'distributor' => '/distributor/dashboard', 'fpo' => '/fpo/dashboard'] as $emailKey => $route) {
            $user = User::query()->where('email', "qa.{$emailKey}@example.invalid")->firstOrFail();
            $this->actingAs($user)->get($route)->assertOk();
        }
        $farmer = User::query()->where('email', 'qa.farmer@example.invalid')->firstOrFail();
        $this->actingAs($farmer)->get('/logistics/dashboard')->assertRedirect('/enterprise');
        $this->actingAs($farmer)->get('/enterprise')->assertOk();
        $this->actingAs($farmer)->get('/invoices')->assertOk();
    }

    public function test_seeder_refuses_credential_file_outside_temp_directory(): void
    {
        $badPath = base_path('storage/logs/should-never-be-written-k38b.json');
        putenv('K38_CREDENTIAL_FILE='.$badPath);
        try {
            $this->expectException(RuntimeException::class);
            $this->seed(K38SyntheticAuthQaSeeder::class);
        } finally {
            putenv('K38_CREDENTIAL_FILE=');
            $this->assertFileDoesNotExist($badPath);
        }
    }

    public function test_seeder_refuses_live_database_target(): void
    {
        $liveDb = database_path('database.sqlite');
        $orig = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => $liveDb]);
        try {
            $this->expectException(RuntimeException::class);
            (new K38SyntheticAuthQaSeeder())->run();
        } finally {
            config(['database.connections.sqlite.database' => $orig]);
        }
    }

    public function test_guests_are_redirected_to_login_when_demo_mode_disabled(): void
    {
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);

        foreach (['/farmer/dashboard', '/supplier/dashboard', '/distributor/dashboard', '/fpo/dashboard', '/buyer/dashboard', '/admin', '/profile', '/notifications', '/logistics/dashboard', '/enterprise', '/invoices'] as $route) {
            $this->get($route)->assertRedirect('/login');
        }
    }

    public function test_invalid_credentials_rejected_and_suspended_login_blocked(): void
    {
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);
        $active = User::factory()->create(['email' => 'qa.login.active@example.invalid', 'role' => 'farmer', 'status' => 'active', 'password' => Hash::make('StrongPass1!')]);
        $suspended = User::factory()->create(['email' => 'qa.login.suspended@example.invalid', 'role' => 'farmer', 'status' => 'suspended', 'password' => Hash::make('StrongPass1!')]);

        $this->post('/login', ['login' => $active->email, 'password' => 'WrongPassword!'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post('/login', ['login' => $suspended->email, 'password' => 'StrongPass1!'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_lands_on_authorized_dashboard_and_enforces_role_separation_and_logout(): void
    {
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);
        $farmer = User::factory()->create(['email' => 'qa.auth.farmer@example.invalid', 'role' => 'farmer', 'status' => 'active', 'password' => Hash::make('StrongPass1!')]);
        $buyer = User::factory()->create(['email' => 'qa.auth.buyer@example.invalid', 'role' => 'buyer', 'status' => 'active', 'password' => Hash::make('StrongPass1!')]);
        $admin = User::factory()->create(['email' => 'qa.auth.admin@example.invalid', 'role' => 'admin', 'status' => 'active', 'password' => Hash::make('StrongPass1!')]);

        // Set Hindi locale before login and confirm it persists
        $this->get('/locale/hi')->assertRedirect();
        $this->post('/login', ['login' => $farmer->email, 'password' => 'StrongPass1!'])->assertRedirect('/farmer/dashboard');
        $this->get('/farmer/dashboard')->assertOk()->assertSee('lang="hi"', false);
        $this->get('/admin')->assertForbidden();
        $this->get('/buyer/dashboard')->assertForbidden();
        $this->get('/profile')->assertOk();
        $this->get('/notifications')->assertOk();

        // Logout invalidates access to protected routes
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
        $this->get('/farmer/dashboard')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');

        // Buyer & Admin positive checks
        $this->actingAs($buyer)->get('/buyer/dashboard')->assertOk();
        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_suspended_authenticated_user_blocked_on_protected_and_shared_routes(): void
    {
        config(['app.demo_mode' => false, 'app.demo_admin_enabled' => false]);
        $suspended = User::factory()->create(['role' => 'farmer', 'status' => 'suspended']);

        $this->actingAs($suspended)->get('/farmer/dashboard')->assertForbidden();
        $this->actingAs($suspended)->get('/profile')->assertForbidden();
        $this->actingAs($suspended)->get('/notifications')->assertForbidden();
    }
}
