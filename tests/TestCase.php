<?php

namespace Tests;

use App\Models\CommercialPayment;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refund through the only supported path: one person requests, a second approves, a third executes.
     */
    protected function refundThroughThreePeople(CommercialPayment $payment, User $initiator, int|float $amount, string $reason): void
    {
        $this->actingAs($initiator)
            ->post(route('payments.refund-requests.store', $payment->id), [
                'transaction_type' => 'refund',
                'amount' => $amount,
                'reason' => $reason,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $request = RefundRequest::where('commercial_payment_id', $payment->id)->latest('id')->firstOrFail();
        foreach (['approve', 'execute'] as $step) {
            $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
                ->post(route("refund-requests.{$step}", $request->id))
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }
    }
}
