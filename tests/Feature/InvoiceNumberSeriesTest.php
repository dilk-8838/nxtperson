<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\FpoOrganization;
use App\Models\Invoice;
use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Services\InvoiceNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class InvoiceNumberSeriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_seller_has_one_consecutive_series(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 12:00', 'Asia/Kolkata'));
        [$first, $second] = User::factory()->count(2)->create(['role' => 'farmer', 'status' => 'active']);

        $this->assertSame('INV/26-27/00001', $this->issue($first)->invoice_number);
        $cancelled = $this->issue($first);
        $cancelled->update(['status' => Invoice::STATUS_CANCELLED]);
        $this->assertSame('INV/26-27/00002', $cancelled->invoice_number);
        $this->assertSame('INV/26-27/00001', $this->issue($second)->invoice_number);
        $this->assertSame('INV/26-27/00003', $this->issue($first)->invoice_number, 'A cancelled number is never used again.');
    }

    public function test_the_series_restarts_on_the_first_of_april_in_india(): void
    {
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);

        $this->travelTo(Carbon::parse('2027-03-31 23:59', 'Asia/Kolkata'));
        $this->assertSame('INV/26-27/00001', $this->issue($seller)->invoice_number);

        // Still 31 March in UTC.
        $this->travelTo(Carbon::parse('2027-04-01 00:01', 'Asia/Kolkata'));
        $invoice = $this->issue($seller);
        $this->assertSame('INV/27-28/00001', $invoice->invoice_number);
        $this->assertSame('2027-04-01', Carbon::parse($invoice->issue_date)->toDateString());
    }

    public function test_a_failed_invoice_leaves_no_gap_and_numbers_stay_within_sixteen_characters(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 12:00', 'Asia/Kolkata'));
        $seller = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $order = $this->order($seller);

        try {
            DB::transaction(function () use ($order): void {
                app(InvoiceNumberService::class)->next($order, now('Asia/Kolkata'));
                throw new RuntimeException('Invoice failed');
            });
        } catch (RuntimeException) {
        }
        $this->assertSame('INV/26-27/00001', $this->issue($seller)->invoice_number);

        DB::table('invoice_sequences')->update(['last_number' => 999998]);
        $this->assertSame(16, strlen($this->issue($seller)->invoice_number));
        $this->expectExceptionMessage('used every invoice number');
        DB::transaction(fn () => app(InvoiceNumberService::class)->next($order, now('Asia/Kolkata')));
    }

    public function test_an_order_cannot_name_a_company_that_is_not_the_sellers(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'status' => 'active']);
        $outsider = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $company = SupplierOrganization::create(['name' => 'Real Seeds', 'slug' => 'real-seeds', 'category' => 'seeds', 'authorized_representative_name' => 'R', 'contact_email' => 'r@example.com', 'contact_phone' => '9876500000', 'operating_address' => 'Anand', 'district' => 'Anand', 'state' => 'Gujarat', 'verification_status' => SupplierOrganization::STATUS_APPROVED, 'is_active' => true]);
        $fpo = FpoOrganization::create(['name' => 'Real FPO', 'slug' => 'real-fpo', 'registration_number' => 'FPO-REAL-1', 'authorized_representative_name' => 'R', 'contact_email' => 'f@example.com', 'contact_phone' => '9876500001', 'registered_address' => 'Anand', 'district' => 'Anand', 'state' => 'Gujarat', 'verification_status' => FpoOrganization::STATUS_APPROVED, 'is_active' => true]);

        foreach (['supplier_organization_id' => $company->id, 'fpo_organization_id' => $fpo->id] as $field => $id) {
            $this->actingAs($buyer)->post(route('orders.store'), [
                'seller_user_id' => $outsider->id, $field => $id, 'delivery_address' => 'Anand', 'delivery_district' => 'Anand',
                'items' => [['item_description' => 'Wheat', 'ordered_quantity' => 1, 'unit' => 'kg', 'unit_price' => 10]],
            ])->assertSessionHasErrors('seller_user_id');
        }

        $lot = ProduceLot::create(['lot_number' => 'LOT-SERIES-1', 'farmer_id' => User::factory()->create(['role' => 'farmer', 'status' => 'active'])->id, 'crop_slug' => Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C'])->slug, 'variety' => 'Lokwan', 'quantity' => 100, 'unit' => 'kg', 'quantity_in_kg' => 100, 'available_quantity_kg' => 100, 'reserved_quantity_kg' => 0, 'sold_quantity_kg' => 0, 'aggregated_quantity_kg' => 0, 'expected_price_per_kg' => 20, 'district' => 'Anand', 'pincode' => '388001', 'harvest_date' => '2027-01-01', 'status' => ProduceLot::STATUS_INVENTORY_AVAILABLE]);
        $this->actingAs($buyer)->post(route('orders.store'), [
            'seller_user_id' => $outsider->id, 'delivery_address' => 'Anand', 'delivery_district' => 'Anand',
            'items' => [['produce_lot_id' => $lot->id, 'item_description' => 'Wheat', 'ordered_quantity' => 1, 'unit' => 'kg', 'unit_price' => 10]],
        ])->assertSessionHasErrors('items');
        $this->assertEquals(100, $lot->fresh()->available_quantity_kg);
        $this->assertSame(0, PurchaseOrder::count());
    }

    private function issue(User $seller): Invoice
    {
        $order = $this->order($seller);
        $this->actingAs($seller)->post(route('orders.invoice.generate', $order->id))->assertSessionHasNoErrors();

        return $order->invoices()->sole();
    }

    private function order(User $seller): PurchaseOrder
    {
        static $n = 0;

        return PurchaseOrder::create([
            'po_number' => 'PO-SERIES-'.(++$n), 'buyer_id' => User::factory()->create(['role' => 'buyer', 'status' => 'active'])->id,
            'seller_user_id' => $seller->id, 'seller_type' => 'farmer', 'item_type' => 'produce', 'item_description' => 'Wheat', 'quantity' => 10,
            'unit' => 'kg', 'unit_price' => 30, 'subtotal' => 300, 'total_amount' => 300, 'delivery_address' => 'Anand', 'delivery_district' => 'Anand',
            'status' => PurchaseOrder::STATUS_CONFIRMED, 'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
    }
}
