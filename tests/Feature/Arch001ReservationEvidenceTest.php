<?php

namespace Tests\Feature;

use App\Models\Crop;
use App\Models\DeliveryEvidence;
use App\Models\InventoryLotBalance;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\ProduceReservationVerification;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseCompartment;
use App\Services\OrganizationMembershipService;
use App\Services\ProduceInventoryService;
use App\Services\ProduceReservationVerificationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Arch001ReservationEvidenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_arch001_reservation_evidence_sod_partial_quarantine_idempotency_and_append_only(): void
    {
        Storage::fake('local');

        $crop = Crop::create(['en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'slug' => 'cotton-arch1', 'category' => 'Cash Crops', 'season' => 'Kharif', 'optimal_temp' => '25-35°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);
        $outsider = User::factory()->create(['role' => 'buyer', 'district' => 'Surat']);

        $buyerOrg = app(OrganizationMembershipService::class)->createBuyerOrganizationWithOwner([
            'name' => 'ARCH1 Buyer Org',
            'contact_email' => 'arch1@buyer.in',
            'contact_phone' => '9876500301',
            'operating_address' => 'Ahmedabad',
            'district' => 'Ahmedabad',
        ], $buyer);

        $warehouse = Warehouse::create([
            'code' => 'WH-ARCH1-'.rand(100, 999),
            'name' => 'ARCH1 Hub',
            'owner_buyer_org_id' => $buyerOrg->id,
            'operator_buyer_org_id' => $buyerOrg->id,
            'address' => 'Sanand',
            'district' => 'Ahmedabad',
        ]);
        $quarantineComp = WarehouseCompartment::create(['warehouse_id' => $warehouse->id, 'code' => 'Q-ARCH1', 'name' => 'Quarantine ARCH1', 'type' => 'zone', 'is_quarantine_zone' => true]);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-ARCH1-'.rand(100, 999),
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Shankar-6',
            'quantity' => 200,
            'unit' => 'kg',
            'quantity_in_kg' => 200,
            'confirmed_quantity_kg' => 200,
            'available_quantity_kg' => 100,
            'reserved_quantity_kg' => 100,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 65,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_PARTIALLY_SOLD,
        ]);

        // Standalone ProduceReservation (no PurchaseOrder fabricated!)
        $reservation = ProduceReservation::create([
            'reservation_number' => 'RES-ARCH1-'.rand(1000, 9999),
            'produce_lot_id' => $lot->id,
            'buyer_id' => $buyer->id,
            'quantity_kg' => 100,
            'price_per_kg' => 65,
            'total_price' => 6500,
            'status' => 'confirmed',
        ]);

        // 1. Direct fulfillment without verified evidence MUST fail
        try {
            app(ProduceInventoryService::class)->transitionReservationStatus($reservation, 'fulfilled');
            $this->fail('Expected ValidationException when fulfilling reservation without verified evidence.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // 2. Outsider cannot upload delivery evidence (403)
        $this->actingAs($outsider)->post(route('delivery-evidence.store'), [
            'transaction_type' => 'produce_reservation',
            'transaction_id' => $reservation->id,
            'evidence_category' => 'delivery_condition',
            'evidence_files' => [UploadedFile::fake()->image('slip.jpg')],
        ])->assertStatus(403);

        // 3. Farmer uploads delivery evidence for ProduceReservation (no PO fabricated)
        $this->actingAs($farmer)->post(route('delivery-evidence.store'), [
            'transaction_type' => 'produce_reservation',
            'transaction_id' => $reservation->id,
            'evidence_category' => 'delivery_condition',
            'notes' => 'Dispatched 100 kg from farm gate',
            'evidence_files' => [UploadedFile::fake()->image('handover.jpg')],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(0, PurchaseOrder::count());
        $evidence = DeliveryEvidence::where('transaction_type', ProduceReservation::class)
            ->where('transaction_id', $reservation->id)
            ->firstOrFail();

        // Outsider cannot stream evidence (403); buyer can stream (200)
        $this->actingAs($outsider)->get(route('delivery-evidence.show', $evidence->id))->assertStatus(403);
        $this->actingAs($buyer)->get(route('delivery-evidence.show', $evidence->id))->assertOk();

        // 4. Separation of duties: Uploader (farmer) CANNOT verify own evidence
        $verifySvc = app(ProduceReservationVerificationService::class);
        try {
            $verifySvc->verifyDelivery($reservation->fresh(), $evidence, $farmer, [
                'accepted_quantity_kg' => 100,
            ], 'arch1-sod-fail');
            $this->fail('Expected ValidationException on self-verification.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('verifier', $e->errors());
        }

        // 5. Outsider cannot verify via HTTP (403)
        $this->actingAs($outsider)->post(route('reservations.verify-delivery', $reservation->id), [
            'delivery_evidence_id' => $evidence->id,
            'accepted_quantity_kg' => 100,
            'idempotency_key' => 'arch1-outsider',
        ])->assertStatus(403);

        // 6. Partial verification by independent buyer: 60 kg accepted, 10 kg rejected (30 kg still pending)
        $this->actingAs($buyer)->post(route('reservations.verify-delivery', $reservation->id), [
            'delivery_evidence_id' => $evidence->id,
            'accepted_quantity_kg' => 60,
            'rejected_quantity_kg' => 10,
            'quarantined_quantity_kg' => 0,
            'idempotency_key' => 'arch1-part-1',
            'notes' => '60 kg sound, 10 kg damaged sacks rejected',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $lot->refresh();
        $reservation->refresh();
        $this->assertSame('confirmed', $reservation->status);
        $this->assertFalse($reservation->isCompletedForRating());
        $this->assertEquals(60.0, (float) $lot->sold_quantity_kg);
        $this->assertEquals(30.0, (float) $lot->reserved_quantity_kg);
        // Rejected 10 kg must NOT return to commercial available_quantity_kg (stays 100.0)
        $this->assertEquals(100.0, (float) $lot->available_quantity_kg);

        // Idempotent replay with same key must NOT double-post
        $verifySvc->verifyDelivery($reservation->fresh(), $evidence, $buyer, [
            'accepted_quantity_kg' => 60,
            'rejected_quantity_kg' => 10,
        ], 'arch1-part-1');
        $this->assertEquals(60.0, (float) $lot->fresh()->sold_quantity_kg);

        // 7. Second partial verification: remaining 30 kg quarantined -> posts to quarantine ledger & fulfills reservation
        $this->actingAs($buyer)->post(route('reservations.verify-delivery', $reservation->id), [
            'delivery_evidence_id' => $evidence->id,
            'accepted_quantity_kg' => 0,
            'rejected_quantity_kg' => 0,
            'quarantined_quantity_kg' => 30,
            'quarantine_compartment_id' => $quarantineComp->id,
            'idempotency_key' => 'arch1-part-2',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $lot->refresh();
        $reservation->refresh();
        $this->assertSame('fulfilled', $reservation->status);
        $this->assertTrue($reservation->isCompletedForRating());
        $this->assertEquals(60.0, (float) $reservation->accepted_quantity_kg);
        $this->assertEquals(10.0, (float) $reservation->rejected_quantity_kg);
        $this->assertEquals(30.0, (float) $reservation->quarantined_quantity_kg);
        $this->assertEquals(0.0, (float) $lot->reserved_quantity_kg);
        $this->assertEquals(60.0, (float) $lot->sold_quantity_kg);

        $quarBal = InventoryLotBalance::where('compartment_id', $quarantineComp->id)->firstOrFail();
        $this->assertEquals(30.0, $quarBal->balanceDecimal());

        // 8. Append-only triggers block UPDATE and DELETE on evidence & verification records
        try {
            DB::table('delivery_evidences')->where('id', $evidence->id)->delete();
            $this->fail('Expected QueryException on deleting delivery_evidences.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Integrity Error', $e->getMessage());
        }

        $verId = ProduceReservationVerification::firstOrFail()->id;
        try {
            DB::table('produce_reservation_verifications')->where('id', $verId)->update(['accepted_quantity_kg' => 999]);
            $this->fail('Expected QueryException on updating produce_reservation_verifications.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Integrity Error', $e->getMessage());
        }
    }

    public function test_arch001_full_rejection_cancels_reservation_and_blocks_rating(): void
    {
        Storage::fake('local');

        $crop = Crop::create(['en_name' => 'Wheat', 'hi_name' => 'गेहूं', 'gu_name' => 'ઘઉં', 'slug' => 'wheat-arch1-rej', 'category' => 'Cereals', 'season' => 'Rabi', 'optimal_temp' => '15-25°C']);
        $farmer = User::factory()->create(['role' => 'farmer', 'district' => 'Rajkot']);
        $buyer = User::factory()->create(['role' => 'buyer', 'district' => 'Ahmedabad']);

        $lot = ProduceLot::create([
            'lot_number' => 'LOT-ARCH1-REJ',
            'farmer_id' => $farmer->id,
            'crop_slug' => $crop->slug,
            'variety' => 'Lokwan',
            'quantity' => 100,
            'unit' => 'kg',
            'quantity_in_kg' => 100,
            'confirmed_quantity_kg' => 100,
            'available_quantity_kg' => 50,
            'reserved_quantity_kg' => 50,
            'sold_quantity_kg' => 0,
            'buyer_sale_price_per_kg' => 30,
            'district' => 'Rajkot',
            'pincode' => '360001',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => ProduceLot::STATUS_PARTIALLY_SOLD,
        ]);

        $reservation = ProduceReservation::create([
            'reservation_number' => 'RES-ARCH1-REJ',
            'produce_lot_id' => $lot->id,
            'buyer_id' => $buyer->id,
            'quantity_kg' => 50,
            'price_per_kg' => 30,
            'total_price' => 1500,
            'status' => 'confirmed',
        ]);

        $this->actingAs($farmer)->post(route('delivery-evidence.store'), [
            'transaction_type' => 'produce_reservation',
            'transaction_id' => $reservation->id,
            'evidence_category' => 'dispatch_condition',
            'evidence_files' => [UploadedFile::fake()->image('dispatch.jpg')],
        ])->assertRedirect();

        $evidence = DeliveryEvidence::where('transaction_type', ProduceReservation::class)
            ->where('transaction_id', $reservation->id)
            ->firstOrFail();

        app(ProduceReservationVerificationService::class)->verifyDelivery($reservation, $evidence, $buyer, [
            'accepted_quantity_kg' => 0,
            'rejected_quantity_kg' => 50,
        ], 'arch1-full-rej');

        $reservation->refresh();
        $lot->refresh();
        $this->assertSame('cancelled', $reservation->status);
        $this->assertFalse($reservation->isCompletedForRating());
        $this->assertEquals(0.0, (float) $lot->sold_quantity_kg);
        $this->assertEquals(50.0, (float) $lot->available_quantity_kg);
    }
}
