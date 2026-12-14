<?php

namespace Tests\Feature;

use App\Models\CorporateEnquiry;
use App\Models\OutboxEvent;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Notifications\EnterpriseAlertNotification;
use App\Notifications\PasswordResetLinkNotification;
use App\Notifications\PurchaseOrderStatusNotification;
use App\Services\DisputeService;
use App\Services\OutboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

class PhaseAOutboxAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_outbox_enqueue_is_idempotent_and_process_pending_does_not_double_dispatch(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $enquiry = CorporateEnquiry::create([
            'enquiry_number' => 'ENQ-TEST-001',
            'type' => 'contact',
            'name' => 'Ramesh Patel',
            'email' => 'ramesh@example.com',
            'phone' => '9876543210',
            'message' => 'Interested in wheat procurement.',
            'status' => 'new',
        ]);

        $outbox = app(OutboxService::class);
        $first = $outbox->enqueue(
            'CorporateEnquirySubmitted',
            'corporate_enquiry',
            $enquiry->id,
            ['enquiry_id' => $enquiry->id],
            "corp_enquiry:{$enquiry->id}"
        );
        $second = $outbox->enqueue(
            'CorporateEnquirySubmitted',
            'corporate_enquiry',
            $enquiry->id,
            ['enquiry_id' => $enquiry->id],
            "corp_enquiry:{$enquiry->id}"
        );

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, OutboxEvent::where('deduplication_key', "corp_enquiry:{$enquiry->id}")->count());

        $stats = $outbox->processPending(50);
        $this->assertEquals(1, $stats['dispatched']);
        $this->assertEquals(0, $stats['failed']);
        $this->assertEquals(0, $stats['permanently_failed']);

        $first->refresh();
        $this->assertEquals('dispatched', $first->status);
        $this->assertNotNull($first->dispatched_at);

        Notification::assertSentToTimes($admin, EnterpriseAlertNotification::class, 1);

        // Second run must not double-dispatch
        $secondStats = $outbox->processPending(50);
        $this->assertEquals(0, $secondStats['dispatched']);
        Notification::assertSentToTimes($admin, EnterpriseAlertNotification::class, 1);
    }

    public function test_outbox_retries_with_backoff_marks_permanently_failed_and_allows_manual_retry(): void
    {
        $outbox = app(OutboxService::class);

        // Non-existent aggregate_id triggers ModelNotFoundException during dispatch
        $event = $outbox->enqueue(
            'PoSlaReminder',
            'purchase_order',
            999999,
            ['order_id' => 999999],
            'po_sla_reminder:999999',
            2
        );

        $firstStats = $outbox->processPending(10);
        $this->assertEquals(1, $firstStats['failed']);
        $this->assertEquals(0, $firstStats['permanently_failed']);

        $event->refresh();
        $this->assertEquals(OutboxEvent::STATUS_FAILED, $event->status);
        $this->assertEquals(1, $event->attempts);
        $this->assertNotNull($event->last_error);
        $this->assertTrue($event->available_at->greaterThan(now()));

        // While in backoff window, processPending must not pick it up
        $duringBackoff = $outbox->processPending(10);
        $this->assertEquals(0, $duringBackoff['failed']);

        // Fast-forward past backoff so second failure hits max_attempts=2 -> permanently_failed
        $event->update(['available_at' => now()->subSecond()]);
        $secondStats = $outbox->processPending(10);
        $this->assertEquals(0, $secondStats['failed']);
        $this->assertEquals(1, $secondStats['permanently_failed']);

        $event->refresh();
        $this->assertEquals(OutboxEvent::STATUS_PERMANENTLY_FAILED, $event->status);
        $this->assertEquals(2, $event->attempts);

        // Admin retryEvent resets to pending and makes immediately available
        $retried = $outbox->retryEvent($event);
        $this->assertEquals(OutboxEvent::STATUS_PENDING, $retried->status);
        $this->assertTrue($retried->available_at->lessThanOrEqualTo(now()->addSecond()));
    }

    public function test_po_sla_command_enqueues_day6_reminder_and_day7_expiry_via_outbox(): void
    {
        Notification::fake();

        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'farmer']);

        $day6Order = PurchaseOrder::create([
            'po_number' => 'PO-SLA-REM-01',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Wheat Bulk Lot',
            'quantity' => 100,
            'unit' => 'kg',
            'unit_price' => 10,
            'delivery_address' => 'Rajkot APMC Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            'currency' => 'INR',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'expires_at' => now()->addHours(12),
        ]);

        $day7Order = PurchaseOrder::create([
            'po_number' => 'PO-SLA-EXP-01',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'item_description' => 'Rice Bulk Lot',
            'quantity' => 200,
            'unit' => 'kg',
            'unit_price' => 10,
            'delivery_address' => 'Rajkot APMC Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            'currency' => 'INR',
            'subtotal' => 2000,
            'tax_amount' => 0,
            'total_amount' => 2000,
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('orders:process-sla')->assertSuccessful();
        $this->artisan('system:process-outbox-and-disputes')->assertSuccessful();

        $day6Order->refresh();
        $day7Order->refresh();

        $this->assertNotNull($day6Order->reminder_sent_at);
        $this->assertEquals(PurchaseOrder::STATUS_EXPIRED, $day7Order->status);

        Notification::assertSentTo($seller, EnterpriseAlertNotification::class);
        Notification::assertSentTo($buyer, PurchaseOrderStatusNotification::class);
        Notification::assertSentTo($seller, PurchaseOrderStatusNotification::class);
    }

    public function test_dispute_l1_l2_l3_and_overdue_sla_enqueue_correct_recipients(): void
    {
        Notification::fake();

        $buyer = User::factory()->create(['role' => 'buyer']);
        $seller = User::factory()->create(['role' => 'supplier']);
        $admin = User::factory()->create(['role' => 'admin']);

        $order = PurchaseOrder::create([
            'po_number' => 'PO-DISP-001',
            'buyer_id' => $buyer->id,
            'seller_user_id' => $seller->id,
            'seller_type' => 'supplier',
            'item_type' => 'produce',
            'item_description' => 'Cotton Shankar-6',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 10,
            'delivery_address' => 'Rajkot APMC Yard',
            'delivery_district' => 'Rajkot',
            'status' => PurchaseOrder::STATUS_CONFIRMED,
            'currency' => 'INR',
            'subtotal' => 5000,
            'tax_amount' => 0,
            'total_amount' => 5000,
        ]);

        $disputeService = app(DisputeService::class);
        $dispute = $disputeService->openDispute($order, $buyer, [
            'category' => 'shortage',
            'notes' => 'Shortage at delivery',
        ]);

        $this->artisan('system:process-outbox-and-disputes')->assertSuccessful();

        // L1: Buyer and Seller notified, Admin NOT notified yet
        Notification::assertSentTo($buyer, EnterpriseAlertNotification::class);
        Notification::assertSentTo($seller, EnterpriseAlertNotification::class);
        Notification::assertNotSentTo($admin, EnterpriseAlertNotification::class);

        // Escalate to L2 -> L3
        $disputeService->escalate($dispute, $buyer, 'Unresolved at L1');
        $disputeService->escalate($dispute->fresh(), $buyer, 'Needs admin arbitration');
        $dispute->refresh();
        $this->assertEquals(3, $dispute->current_level);

        // Also mark SLA overdue to verify DisputeSlaOverdue alert
        $dispute->update(['sla_due_at' => now()->subHour()]);

        $this->artisan('system:process-outbox-and-disputes')->assertSuccessful();

        Notification::assertSentTo($admin, EnterpriseAlertNotification::class);
        $this->assertDatabaseHas('outbox_events', [
            'event_type' => 'DisputeSlaOverdue',
            'aggregate_id' => $dispute->id,
            'status' => OutboxEvent::STATUS_DISPATCHED,
        ]);
    }

    public function test_corporate_enquiry_persists_even_if_outbox_enqueue_throws(): void
    {
        $mock = Mockery::mock(OutboxService::class);
        $mock->shouldReceive('enqueue')->once()->andThrow(new \RuntimeException('Simulated outbox failure'));
        $this->app->instance(OutboxService::class, $mock);

        $response = $this->post('/contact', [
            'name' => 'Kiran Verma',
            'email' => 'kiran@example.com',
            'phone' => '9988776655',
            'subject' => 'Enterprise Procurement Inquiry',
            'message' => 'Need enterprise procurement quote.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('corporate_enquiries', [
            'email' => 'kiran@example.com',
            'type' => 'contact',
        ]);
    }

    public function test_password_reset_sends_notification_enforces_expiry_single_use_and_invalidates_sessions(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset.user@example.com',
            'password' => Hash::make('OldPassword123!'),
        ]);

        // Seed an active DB session for the user
        DB::table('sessions')->insert([
            'id' => 'active-session-id-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => now()->timestamp,
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'));

        $capturedToken = null;
        Notification::assertSentTo($user, PasswordResetLinkNotification::class, function (PasswordResetLinkNotification $notification) use (&$capturedToken) {
            $capturedToken = $notification->token;

            return strlen($capturedToken) === 64;
        });

        $this->assertNotNull($capturedToken);

        // Invalid token must fail
        $this->post(route('password.update'), [
            'token' => 'wrong-token',
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('email');

        // Expired token (> 60 minutes) must fail and delete token
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(65)]);

        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // Request fresh token and reset password cleanly
        $this->post(route('password.email'), ['email' => $user->email]);
        $freshToken = null;
        Notification::assertSentTo($user, PasswordResetLinkNotification::class, function (PasswordResetLinkNotification $notification) use (&$freshToken) {
            $freshToken = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $freshToken,
            'email' => $user->email,
            'password' => 'BrandNewPass99!',
            'password_confirmation' => 'BrandNewPass99!',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPass99!', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('sessions', ['id' => 'active-session-id-123']);

        // Token is single-use
        $this->post(route('password.update'), [
            'token' => $freshToken,
            'email' => $user->email,
            'password' => 'AnotherPass99!',
            'password_confirmation' => 'AnotherPass99!',
        ])->assertSessionHasErrors('email');
    }
}
