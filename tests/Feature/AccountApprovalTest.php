<?php

namespace Tests\Feature;

use App\Models\FarmerProfile;
use App\Models\User;
use App\Notifications\AccountAwaitingApprovalNotification;
use App\Notifications\FarmerVerificationStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountApprovalTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [
            'farmer' => ['farmer', 'farmerProfile', '/sell-produce', '/admin/farmers', 'dashboard'],
            'buyer' => ['buyer', 'buyerProfile', '/rfqs', '/admin/buyers', 'buyer.dashboard'],
        ];
    }

    #[DataProvider('roles')]
    public function test_registration_without_a_document_waits_for_an_administrator(string $role, string $relation, string $tradeUrl, string $queueUrl, string $home): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->post('/register', [
            'role' => $role, 'name' => 'New Person', 'email' => 'new@example.com', 'phone' => '9876501234',
            'password' => 'Passw0rd!23', 'password_confirmation' => 'Passw0rd!23', 'district' => 'Anand',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertSame('pending', $user->{$relation}->verification_status);
        $this->assertNull($user->{$relation}->verified_at);
        Notification::assertSentTo($admin, AccountAwaitingApprovalNotification::class);

        // Browsing works and says why trading does not.
        $this->actingAs($user)->get(route($home))->assertOk()->assertSee('waiting for administrator approval');
        $this->actingAs($user)->post($tradeUrl, [])->assertRedirect(route('profile.show'))->assertSessionHasErrors('account');
        $this->actingAs($user)->postJson($tradeUrl, [])->assertForbidden();
        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('name="verification_document"', false);

        // Only an administrator can approve.
        $reviewUrl = "{$queueUrl}/{$user->{$relation}->id}/review";
        $this->actingAs($user)->post($reviewUrl, ['action' => 'approve'])->assertForbidden();
        $this->actingAs($admin)->get($queueUrl.'?status=pending&search=New')->assertOk()->assertSee('New Person');
        $this->actingAs($admin)->post($reviewUrl, ['action' => 'approve'])->assertSessionHas('success');

        $user = $user->fresh();
        $this->assertSame('verified', $user->{$relation}->verification_status);
        $this->assertSame($admin->id, (int) $user->{$relation}->verified_by);
        // The empty form now reaches its own validation instead of the approval stop.
        $this->actingAs($user)->post($tradeUrl, [])->assertSessionDoesntHaveErrors('account')->assertSessionHasErrors();
    }

    public function test_rejected_suspended_and_missing_profiles_cannot_trade(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $this->assertNull($farmer->fresh()->approvalNotice());

        foreach (['rejected', 'suspended', 'pending'] as $status) {
            $farmer->farmerProfile()->update(['verification_status' => $status]);
            $this->assertNotNull($farmer->fresh()->approvalNotice(), $status);
        }

        $farmer->farmerProfile()->delete();
        $this->assertNotNull($farmer->fresh()->approvalNotice());
        $this->assertSame('pending', FarmerProfile::create(['user_id' => $farmer->id])->fresh()->verification_status);
        $this->assertNull(User::factory()->create(['role' => 'supplier'])->approvalNotice(), 'Companies have their own approval.');
    }

    public function test_a_rejected_farmer_is_told_why(): void
    {
        Notification::fake();
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)->post("/admin/farmers/{$farmer->farmerProfile->id}/review", ['action' => 'reject', 'rejection_reason' => 'Blurred land record']);

        Notification::assertSentTo($farmer, FarmerVerificationStatusNotification::class, fn ($n) => str_contains($n->toArray($farmer)['message'], 'Blurred land record'));
        $this->actingAs($farmer->fresh())->get(route('profile.show'))->assertSee('Blurred land record');
    }

    public function test_every_route_that_commits_a_buyer_or_farmer_is_covered(): void
    {
        $covered = collect(Route::getRoutes())->filter(fn ($r) => in_array('approved', $r->gatherMiddleware(), true))->map(fn ($r) => $r->getName())->sort()->values()->all();

        $this->assertSame([
            'buyer.lot.reserve', 'buyer.requirements.store', 'farmer.cart.checkout', 'farmer.lots.submit', 'farmer.sell.store',
            'orders.accept', 'orders.store', 'quotations.accept', 'quotations.store', 'rfqs.store',
        ], $covered);
    }
}
