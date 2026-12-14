<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PreviewSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $farmer;

    protected User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('role', 'admin')->first();
        $this->farmer = User::where('role', 'farmer')->first();
        $this->buyer = User::where('role', 'buyer')->first();
    }

    public function test_demo_admin_switching_is_blocked_by_default_when_disabled(): void
    {
        config([
            'app.demo_mode' => true,
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => null,
        ]);

        // Attempting to switch to admin without authorization must be 403 Forbidden
        $response = $this->post(route('demo.switch-role'), ['role' => 'admin']);
        $response->assertStatus(403);
        $this->assertGuest();
    }

    public function test_ordinary_demo_role_switching_remains_available(): void
    {
        config([
            'app.demo_mode' => true,
            'app.demo_admin_enabled' => false,
        ]);

        // Farmer switching works
        $farmerRes = $this->post(route('demo.switch-role'), ['role' => 'farmer']);
        $farmerRes->assertRedirect();
        $this->assertAuthenticated();
        $this->assertEquals('farmer', Auth::user()->role);

        // Buyer switching works
        $buyerRes = $this->post(route('demo.switch-role'), ['role' => 'buyer']);
        $buyerRes->assertRedirect();
        $this->assertAuthenticated();
        $this->assertEquals('buyer', Auth::user()->role);
    }

    public function test_preview_admin_key_unlocks_admin_role_switching(): void
    {
        config([
            'app.demo_mode' => true,
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => 'secret-preview-token-2026',
        ]);

        // Invalid key fails
        $failUnlock = $this->post(route('demo.admin-unlock'), [
            'admin_key' => 'wrong-passkey',
        ]);
        $failUnlock->assertSessionHasErrors('admin_key');

        // Valid key unlocks session
        $successUnlock = $this->post(route('demo.admin-unlock'), [
            'admin_key' => 'secret-preview-token-2026',
        ]);
        $successUnlock->assertRedirect();
        $this->assertTrue(session('preview_admin_authorized'));

        // Once unlocked, switching to admin succeeds
        $switchRes = $this->post(route('demo.switch-role'), ['role' => 'admin']);
        $switchRes->assertRedirect();
        $this->assertAuthenticated();
        $this->assertEquals('admin', Auth::user()->role);
    }

    public function test_admin_unlock_with_empty_or_invalid_key_fails(): void
    {
        config([
            'app.demo_mode' => true,
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => 'secure-passkey-99',
        ]);

        // Empty key fails validation
        $emptyRes = $this->post(route('demo.admin-unlock'), ['admin_key' => '']);
        $emptyRes->assertSessionHasErrors('admin_key');
        $this->assertFalse(session()->has('preview_admin_authorized'));

        // Invalid key fails authorization
        $invalidRes = $this->post(route('demo.admin-unlock'), ['admin_key' => 'incorrect-passkey']);
        $invalidRes->assertSessionHasErrors('admin_key');
        $this->assertFalse(session()->has('preview_admin_authorized'));
    }

    public function test_preview_admin_key_can_be_passed_directly_in_switch_role_request(): void
    {
        config([
            'app.demo_mode' => true,
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => 'direct-header-key-xyz',
        ]);

        // Direct key in payload allows instant switch
        $response = $this->post(route('demo.switch-role'), [
            'role' => 'admin',
            'admin_key' => 'direct-header-key-xyz',
        ]);
        $response->assertRedirect();
        $this->assertAuthenticated();
        $this->assertEquals('admin', Auth::user()->role);
    }

    public function test_unauthenticated_session_with_admin_role_cannot_access_admin_portal(): void
    {
        config(['app.demo_mode' => true]);

        // Anonymous user attempting to pass session demo_role=admin is redirected to login
        $response = $this->withSession(['demo_role' => 'admin'])->get('/admin');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_farmer_cannot_access_admin_portal(): void
    {
        $response = $this->actingAs($this->farmer)
            ->withSession(['demo_role' => 'admin']) // Attempting to tamper with session role
            ->get('/admin');

        $response->assertStatus(403);
    }

    public function test_simulated_otp_rejects_administrator_phone_numbers(): void
    {
        config(['app.demo_mode' => true]);

        // Attempting to request OTP for admin phone number is rejected
        $sendResponse = $this->post(route('demo.send-otp'), [
            'phone' => $this->admin->phone,
        ]);
        $sendResponse->assertSessionHasErrors('phone');

        // Attempting to verify OTP for admin phone number is rejected
        $verifyResponse = $this->post(route('demo.verify-otp'), [
            'phone' => $this->admin->phone,
            'otp' => '123456',
        ]);
        $verifyResponse->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_direct_admin_login_with_predictable_demo_password_is_rejected_when_admin_disabled(): void
    {
        config([
            'app.demo_admin_enabled' => false,
            'app.admin_preview_password' => null,
            'app.preview_admin_key' => null,
        ]);

        $response = $this->post(route('login.submit'), [
            'login' => $this->admin->email,
            'password' => 'demo1234',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_direct_admin_login_with_configured_owner_preview_password_succeeds(): void
    {
        config([
            'app.demo_admin_enabled' => false,
            'app.admin_preview_password' => 'MySecureOwnerPass!2026',
            'app.preview_admin_key' => null,
        ]);

        // Wrong password fails
        $failResponse = $this->post(route('login.submit'), [
            'login' => $this->admin->email,
            'password' => 'wrong-pass',
        ]);
        $failResponse->assertSessionHasErrors('login');
        $this->assertGuest();

        // Correct configured owner password succeeds
        $successResponse = $this->post(route('login.submit'), [
            'login' => $this->admin->email,
            'password' => 'MySecureOwnerPass!2026',
        ]);
        $successResponse->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($this->admin);

        // Owner can access admin overview
        $adminDashboard = $this->get('/admin');
        $adminDashboard->assertOk();
    }

    public function test_direct_admin_login_with_preview_admin_key_succeeds(): void
    {
        config([
            'app.demo_admin_enabled' => false,
            'app.preview_admin_key' => 'token-abc-123',
            'app.admin_preview_password' => null,
        ]);

        $response = $this->post(route('login.submit'), [
            'login' => $this->admin->email,
            'password' => 'anything',
            'admin_key' => 'token-abc-123',
        ]);

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_logout_clears_preview_admin_authorization(): void
    {
        $this->actingAs($this->admin);
        session(['preview_admin_authorized' => true, 'demo_role' => 'admin']);

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertFalse(session()->has('preview_admin_authorized'));
    }

    public function test_notification_polling_never_resolves_admin_for_unauthenticated_visitors(): void
    {
        config(['app.demo_mode' => true]);

        // Unauthenticated visitors must be redirected to login rather than resolving demo/admin notifications
        $response = $this->withSession(['demo_role' => 'admin'])->get(route('notifications.poll'));
        $response->assertRedirect(route('login'));
    }

    public function test_unauthorized_document_streaming_is_rejected(): void
    {
        // Unauthenticated visitor attempting to stream private verification docs is redirected to login (302)
        $unauth = $this->get(route('admin.verification-documents.show', [
            'type' => 'farmer',
            'id' => 1,
        ]));
        $unauth->assertRedirect(route('login'));

        // Authenticated non-owner farmer attempting to stream third-party buyer document -> 403
        $forbidden = $this->actingAs($this->farmer)->get(route('admin.verification-documents.show', [
            'type' => 'buyer',
            'id' => 1,
        ]));
        $forbidden->assertStatus(403);
    }
}
