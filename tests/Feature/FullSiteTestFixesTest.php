<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Crop;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Faults found while using every form on the site like a visitor, 1 January 2027.
 */
class FullSiteTestFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active', 'phone' => '9876500100']);
        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton', 'category' => 'Cash', 'season' => 'Kharif', 'optimal_temp' => '25-35°C', 'is_active' => true]);
    }

    public function test_the_advisory_result_page_opens_after_submitting_and_makes_no_false_claims(): void
    {
        config(['session.serialization' => 'json']);
        $this->actingAs($this->farmer)->post('/farmer/advisory', ['crop_slug' => 'cotton', 'issue_description' => 'Yellow spots on the leaves'])->assertSessionHas('latest_advisory_id');

        $ticket = Advisory::sole();
        $this->assertSame($this->farmer->id, (int) $ticket->farmer_id);
        $this->assertNull($ticket->assigned_agronomist);
        $this->withSession(['latest_advisory_id' => $ticket->id])->actingAs($this->farmer)->get('/farmer/advisory')->assertOk()->assertSee($ticket->ticket_number);
    }

    public function test_a_farmer_without_a_phone_does_not_see_other_peoples_tickets(): void
    {
        Advisory::create(['ticket_number' => 'OTHER-1', 'crop_slug' => 'cotton', 'farmer_name' => 'Someone', 'farmer_phone' => null, 'farmer_district' => 'Anand', 'issue_description' => 'x', 'ai_diagnosis_title' => 'x', 'ai_diagnosis_description' => 'x', 'ai_recommended_solution' => 'x', 'status' => 'pending_agronomist']);
        $this->farmer->update(['phone' => null]);

        $this->actingAs($this->farmer->fresh())->get('/farmer/advisory')->assertOk()->assertDontSee('OTHER-1');
    }

    public function test_a_lot_on_sale_cannot_be_rejected_regraded_or_repriced_and_steps_keep_their_order(): void
    {
        $lot = $this->lot(ProduceLot::STATUS_PARTIALLY_SOLD);
        foreach (['reject' => ['rejection_reason' => 'x'], 'override-grade' => ['grade' => 'Bad', 'override_notes' => 'x'], 'approve-procurement' => ['approved_procurement_price_per_kg' => 60, 'buyer_sale_price_per_kg' => 66], 'confirm-purchase' => ['confirmed_quantity_kg' => 5]] as $step => $data) {
            $this->actingAs($this->admin)->post("/admin/produce/{$lot->id}/{$step}", $data)->assertSessionHasErrors('status');
        }
        $this->assertSame(ProduceLot::STATUS_PARTIALLY_SOLD, $lot->fresh()->status);

        $lot->update(['status' => ProduceLot::STATUS_UNDER_REVIEW]);
        $this->actingAs($this->admin)->post("/admin/produce/{$lot->id}/confirm-purchase", ['confirmed_quantity_kg' => 5])->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->post("/admin/produce/{$lot->id}/approve-procurement", ['approved_procurement_price_per_kg' => 60, 'buyer_sale_price_per_kg' => 66])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/produce/{$lot->id}/confirm-purchase", ['confirmed_quantity_kg' => 100])->assertSessionHasNoErrors();
        $this->assertSame(ProduceLot::STATUS_PURCHASE_CONFIRMED, $lot->fresh()->status);
    }

    public function test_a_farmer_cannot_raise_an_approved_quantity(): void
    {
        $lot = $this->lot(ProduceLot::STATUS_INVENTORY_AVAILABLE, ['confirmed_quantity_kg' => 100]);
        $form = ['variety' => 'S6', 'unit' => 'kg', 'district' => 'Anand', 'pincode' => '388001', 'harvest_date' => '2026-12-01', 'farming_method' => 'organic'];

        $this->actingAs($this->farmer)->put("/farmer/lots/{$lot->id}", $form + ['quantity' => 5000])->assertSessionHasErrors('quantity');
        $this->actingAs($this->farmer)->put("/farmer/lots/{$lot->id}", $form + ['quantity' => 80])->assertSessionHasNoErrors();
        $this->assertEquals(80, $lot->fresh()->available_quantity_kg);
    }

    public function test_an_advance_payment_is_saved_and_the_seller_is_told(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $order = PurchaseOrder::create([
            'po_number' => 'PO-FST-1', 'buyer_id' => $buyer->id, 'seller_user_id' => $this->farmer->id, 'seller_type' => 'farmer', 'item_type' => 'produce', 'item_description' => 'Cotton',
            'quantity' => 10, 'unit' => 'kg', 'unit_price' => 60, 'subtotal' => 600, 'total_amount' => 600, 'delivery_address' => 'Anand', 'delivery_district' => 'Anand',
            'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);

        $this->actingAs($buyer)->post(route('orders.advance-payments.store', $order), ['amount' => 200, 'payment_method' => 'bank_transfer_neft', 'transaction_reference' => 'UTR-FST-1', 'payment_date' => now()->toDateString()])
            ->assertSessionHasNoErrors()->assertRedirect(route('orders.show', $order));

        $this->assertSame(route('orders.show', $order), $this->farmer->notifications()->sole()->data['view_url']);
    }

    public function test_every_public_address_without_parameters_opens(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), '{')) {
                $this->assertLessThan(500, $this->get('/'.$route->uri())->getStatusCode(), $route->uri());
            }
        }
    }

    private function lot(string $status, array $with = []): ProduceLot
    {
        return ProduceLot::create($with + [
            'lot_number' => 'LOT-FST-1', 'farmer_id' => $this->farmer->id, 'crop_slug' => 'cotton', 'variety' => 'S6', 'quantity' => 100, 'unit' => 'kg',
            'quantity_in_kg' => 100, 'available_quantity_kg' => 100, 'district' => 'Anand', 'pincode' => '388001', 'harvest_date' => '2026-12-01', 'status' => $status,
        ]);
    }
}
