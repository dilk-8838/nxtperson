<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Crop;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

    public function test_a_buyer_without_a_warehouse_confirms_receipt_and_the_seller_cannot(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $order = PurchaseOrder::create([
            'po_number' => 'PO-FST-2', 'buyer_id' => $buyer->id, 'seller_user_id' => $this->farmer->id, 'seller_type' => 'farmer', 'item_type' => 'produce', 'item_description' => 'Cotton',
            'quantity' => 10, 'dispatched_quantity' => 10, 'unit' => 'kg', 'unit_price' => 60, 'subtotal' => 600, 'total_amount' => 600, 'delivery_address' => 'Anand', 'delivery_district' => 'Anand',
            'status' => PurchaseOrder::STATUS_DISPATCHED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
        $order->items()->create(['item_type' => 'produce', 'item_description' => 'Cotton', 'ordered_quantity' => 10, 'dispatched_quantity' => 10, 'accepted_quantity' => 0, 'unit' => 'kg', 'canonical_weight_kg' => 10, 'unit_price' => 60, 'line_total' => 600]);
        $shipment = Shipment::create(['shipment_number' => 'SHP-FST-1', 'purchase_order_id' => $order->id, 'transporter_name' => 'T', 'vehicle_number' => 'GJ01AB1234', 'driver_name' => 'D', 'driver_phone' => '9876500000', 'status' => 'dispatched', 'dispatched_at' => now()]);
        $confirm = fn (User $by) => $this->actingAs($by)->post(route('orders.status', $order), ['status' => 'delivered']);

        $confirm($buyer)->assertSessionHasErrors('status');
        $this->actingAs($this->farmer)->post(route('orders.invoice.generate', $order))->assertSessionHasErrors('order');
        $this->actingAs($buyer)->post(route('shipments.arrive', $shipment))->assertSessionHasNoErrors();
        $confirm($this->farmer)->assertSessionHasErrors('status');
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertSee('I received the goods');
        $confirm($buyer)->assertSessionHasNoErrors();
        $this->assertSame(PurchaseOrder::STATUS_DELIVERED, $order->fresh()->status);
        $this->actingAs($this->farmer)->get(route('orders.show', $order))->assertSee('Generate Tax Invoice');
        $this->actingAs($this->farmer)->post(route('orders.invoice.generate', $order))->assertSessionHasNoErrors();
        $this->assertEquals(600, $order->invoices()->sole()->total_amount);
    }

    public function test_the_same_phone_written_differently_is_refused_not_a_crash(): void
    {
        $this->post('/register', ['role' => 'farmer', 'name' => 'Copy', 'email' => 'copy@example.com', 'phone' => '98765-00100', 'password' => 'Passw0rd!23', 'password_confirmation' => 'Passw0rd!23', 'district' => 'Anand'])->assertSessionHasErrors('phone');
        $other = User::factory()->create(['role' => 'buyer', 'status' => 'active', 'phone' => '9876500999']);
        $this->flushSession();
        $this->actingAs($other)->post('/profile', ['name' => 'X', 'email' => $other->email, 'phone' => '98765 00100', 'district' => 'Anand'])->assertSessionHasErrors('phone');
    }

    public function test_an_fpo_can_add_a_second_person_who_can_approve_quality(): void
    {
        $head = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $fpo = FpoOrganization::create(['name' => 'Team FPO', 'slug' => 'team-fpo', 'registration_number' => 'FPO-T-1', 'authorized_representative_name' => 'H', 'contact_email' => 'h@example.com', 'contact_phone' => '9876500001', 'registered_address' => 'Anand', 'district' => 'Anand', 'state' => 'Gujarat', 'verification_status' => FpoOrganization::STATUS_APPROVED, 'is_active' => true]);
        FpoMember::create(['fpo_organization_id' => $fpo->id, 'user_id' => $head->id, 'role_in_fpo' => 'admin', 'status' => 'active', 'is_primary' => true]);
        $add = fn (array $with = []) => $this->actingAs($head)->post(route('fpo.staff-members.store'), $with + ['name' => 'Second', 'email' => 'second@example.com', 'phone' => '98765 00222', 'role_in_fpo' => 'ceo']);

        $add(['email' => $this->farmer->email])->assertSessionHasErrors('email');
        $add(['phone' => $this->farmer->phone])->assertSessionHasErrors('phone');
        $add(['role_in_fpo' => 'admin'])->assertSessionHasErrors('role_in_fpo');
        $add()->assertSessionHasNoErrors();
        $add()->assertSessionHasErrors('email');

        $second = User::where('email', 'second@example.com')->sole();
        $this->assertTrue($second->isActiveInFpo($fpo->id, ['ceo']));
        $this->actingAs($head)->get(route('fpo.dashboard'))->assertOk()->assertSee('second@example.com');
        $this->actingAs($second)->post(route('fpo.staff-members.store'), [])->assertStatus(302);
        $this->actingAs($this->farmer)->post(route('fpo.staff-members.store'), [])->assertForbidden();
    }

    public function test_password_guessing_is_stopped_after_five_tries(): void
    {
        $try = fn (string $password) => $this->post('/login', ['login' => $this->farmer->email, 'password' => $password]);

        foreach (range(1, 5) as $n) {
            $try("wrong{$n}");
        }
        $try('password')->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $try('password')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->farmer);
    }

    public function test_an_email_containing_digits_is_not_matched_to_a_phone(): void
    {
        $this->post('/login', ['login' => $this->farmer->phone.'@example.com', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_pages_only_accept_scripts_from_this_site(): void
    {
        $this->assertStringContainsString("object-src 'none'", (string) $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_the_crops_page_lists_crops_and_is_in_the_menu(): void
    {
        $this->get('/crops')->assertOk()->assertSee('Cotton')->assertSee(route('crops.show', 'cotton'));
        $this->get('/')->assertSee(route('crops.index'));
    }

    public function test_no_form_on_the_site_pretends_to_submit(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertDoesNotMatchRegularExpression('/<form[^>]*onsubmit="[^"]*(preventDefault|handleEnrol)/', $view->getContents(), $view->getRelativePathname());
        }
    }

    public function test_every_public_address_without_parameters_opens(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), '{')) {
                $this->assertLessThan(500, $this->get('/'.$route->uri())->getStatusCode(), $route->uri());
            }
        }
    }

    public function test_every_link_in_a_section_bar_has_exactly_one_target(): void
    {
        foreach (['/about', '/careers', '/download-app', '/partner-network', '/products/food-packaging', '/products/it', '/services/agriculture', '/services/agriculture/agripreneur', '/services/agriculture/farmer', '/services/food-packaging', '/services/it-technology', '/solutions'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<ul data-nxt-elastic-x.*?<\/ul>/s', $html, $bar), $page);
            preg_match_all('/href="#([^"]+)"/', $bar[0], $links);
            foreach ($links[1] as $id) {
                $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), $page.' #'.$id);
            }
        }
    }

    public function test_only_buyers_get_links_to_the_buyer_dashboard(): void
    {
        foreach (['farmer', 'supplier', 'admin', 'buyer'] as $role) {
            $user = User::factory()->create(['role' => $role, 'status' => 'active']);
            foreach (['/enterprise', '/rfqs', '/solutions'] as $page) {
                $found = str_contains($this->actingAs($user)->get($page)->assertOk()->getContent(), 'href="'.route('buyer.dashboard').'"');
                $this->assertSame($role === 'buyer', $found, $role.' '.$page);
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
