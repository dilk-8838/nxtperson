<?php

namespace Tests\Feature;

use App\Models\ProduceLot;
use App\Models\PurchaseOrder;
use App\Models\Rating;
use App\Models\RatingDispute;
use App\Models\RatingEvidence;
use App\Models\User;
use App\Notifications\DisputeResolvedNotification;
use App\Notifications\RatingDisputedNotification;
use App\Notifications\RatingReceivedNotification;
use App\Notifications\RatingResponseNotification;
use App\Services\Rating\ReputationCalculationService;
use App\Services\Rating\TransactionVerificationService;
use Database\Seeders\RatingCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifiedRatingAndReputationTest extends TestCase
{
    use RefreshDatabase;

    protected User $farmer;

    protected User $buyer;

    protected User $otherUser;

    protected User $admin;

    protected ProduceLot $lot;

    protected PurchaseOrder $completedOrder;

    protected PurchaseOrder $incompleteOrder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RatingCategorySeeder::class);

        $this->farmer = User::create([
            'name' => 'Ramesh Patel',
            'email' => 'ramesh.farmer@example.com',
            'phone' => '9876543001',
            'role' => 'farmer',
            'status' => 'active',
            'district' => 'Rajkot',
            'password' => bcrypt('password123'),
        ]);

        $this->buyer = User::create([
            'name' => 'Adani Agri Procurement',
            'email' => 'adani.buyer@example.com',
            'phone' => '9876543002',
            'role' => 'buyer',
            'status' => 'active',
            'district' => 'Ahmedabad',
            'password' => bcrypt('password123'),
        ]);

        $this->otherUser = User::create([
            'name' => 'Unrelated User',
            'email' => 'unrelated@example.com',
            'phone' => '9876543003',
            'role' => 'farmer',
            'status' => 'active',
            'district' => 'Surat',
            'password' => bcrypt('password123'),
        ]);

        $this->admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'phone' => '9876543099',
            'role' => 'admin',
            'status' => 'active',
            'district' => 'Gandhinagar',
            'password' => bcrypt('password123'),
        ]);

        $this->lot = ProduceLot::create([
            'lot_number' => 'LOT-TEST-101',
            'farmer_id' => $this->farmer->id,
            'crop_slug' => 'cotton',
            'variety' => 'Shankar-6 Premium Cotton',
            'quantity' => 1000,
            'unit' => 'kg',
            'quantity_in_kg' => 1000,
            'district' => 'Rajkot',
            'taluka' => 'Gondal',
            'pincode' => '360311',
            'harvest_date' => now()->subDays(5),
            'status' => ProduceLot::STATUS_PURCHASE_CONFIRMED,
            'approved_grade' => 'Good',
            'buyer_sale_price_per_kg' => 75.00,
            'available_quantity_kg' => 0,
            'sold_quantity_kg' => 1000,
        ]);

        // Completed delivered order
        $this->completedOrder = PurchaseOrder::create([
            'po_number' => 'PO-TEST-DELIVERED',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $this->lot->id,
            'item_description' => 'Shankar-6 Premium Cotton (1000 kg)',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 75.00,
            'subtotal' => 75000.00,
            'additional_charges' => 2000.00,
            'tax_amount' => 3750.00,
            'total_amount' => 80750.00,
            'delivery_address' => 'Plot 42, GIDC Sanand, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_DELIVERED,
            'payment_status' => PurchaseOrder::PAYMENT_PAID_OFFLINE,
            'actual_delivery_date' => now()->subDays(2),
        ]);

        // Incomplete pending order
        $this->incompleteOrder = PurchaseOrder::create([
            'po_number' => 'PO-TEST-PENDING',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $this->lot->id,
            'item_description' => 'Shankar-6 Premium Cotton (Pending)',
            'quantity' => 500,
            'unit' => 'kg',
            'unit_price' => 75.00,
            'subtotal' => 37500.00,
            'total_amount' => 37500.00,
            'delivery_address' => 'Plot 42, GIDC Sanand, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
        ]);
    }

    /**
     * 1. Transaction Verification: Completed transaction can be rated.
     */
    public function test_completed_transaction_allows_verified_ratings(): void
    {
        $verificationService = app(TransactionVerificationService::class);

        $this->assertTrue($this->completedOrder->isCompletedForRating());

        // Buyer eligible targets: Farmer and Produce Lot
        $buyerTargets = $verificationService->getEligibleTargets($this->buyer, $this->completedOrder);
        $this->assertCount(2, $buyerTargets);

        $targetTypes = array_column($buyerTargets, 'type');
        $this->assertContains(User::class, $targetTypes);
        $this->assertContains(ProduceLot::class, $targetTypes);

        // Farmer eligible target: Buyer
        $farmerTargets = $verificationService->getEligibleTargets($this->farmer, $this->completedOrder);
        $this->assertCount(1, $farmerTargets);
        $this->assertEquals($this->buyer->id, $farmerTargets[0]['id']);
        $this->assertEquals('buyer', $farmerTargets[0]['entity_category']);
    }

    /**
     * 2. Incomplete transaction cannot be rated.
     */
    public function test_incomplete_transaction_cannot_be_rated(): void
    {
        $verificationService = app(TransactionVerificationService::class);

        $this->assertFalse($this->incompleteOrder->isCompletedForRating());

        $targets = $verificationService->getEligibleTargets($this->buyer, $this->incompleteOrder);
        $this->assertEmpty($targets);

        $response = $this->actingAs($this->buyer)->get(route('ratings.create', [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->incompleteOrder->id,
        ]));

        $response->assertSessionHas('error');
    }

    /**
     * 3. Unrelated user cannot rate.
     */
    public function test_unrelated_user_cannot_rate(): void
    {
        $verificationService = app(TransactionVerificationService::class);

        $targets = $verificationService->getEligibleTargets($this->otherUser, $this->completedOrder);
        $this->assertEmpty($targets);

        $response = $this->actingAs($this->otherUser)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 5,
        ]);

        $response->assertSessionHasErrors('target');
    }

    /**
     * 4. User cannot rate themselves.
     */
    public function test_user_cannot_rate_themselves(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->buyer->id,
            'overall_rating' => 5,
        ]);

        $response->assertSessionHasErrors('target');
    }

    /**
     * 5. Duplicate rating on same transaction and target is rejected.
     */
    public function test_duplicate_rating_is_rejected(): void
    {
        Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 5,
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
        ]);

        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 4,
        ]);

        $response->assertSessionHasErrors('target');
    }

    /**
     * 6. One transaction supports legitimate multi-entity ratings (Buyer rates farmer, and rates produce lot).
     */
    public function test_one_transaction_supports_legitimate_multi_entity_ratings(): void
    {
        // 1. Buyer rates Farmer (5 stars)
        $resp1 = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 5,
            'review_text' => 'Outstanding communication and timely dispatch.',
        ]);
        $resp1->assertRedirect();

        // 2. Buyer rates Produce Lot (4 stars) on SAME order
        $resp2 = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => ProduceLot::class,
            'target_id' => $this->lot->id,
            'overall_rating' => 4,
            'review_text' => 'Good staple length and color.',
        ]);
        $resp2->assertRedirect();

        // 3. Farmer rates Buyer on SAME order
        $resp3 = $this->actingAs($this->farmer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->buyer->id,
            'overall_rating' => 5,
            'review_text' => 'Fast payment settlement.',
        ]);
        $resp3->assertRedirect();

        $this->assertEquals(3, Rating::where('transaction_id', $this->completedOrder->id)->count());
    }

    /**
     * 7. 1-star or 2-star review without evidence is rejected.
     */
    public function test_negative_rating_without_evidence_is_rejected(): void
    {
        // 1-star without evidence
        $resp1 = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 1,
            'review_text' => 'Produce arrived rotten.',
        ]);
        $resp1->assertSessionHasErrors('evidence');

        // 2-star without evidence
        $resp2 = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 2,
            'review_text' => 'Severely damaged packaging.',
        ]);
        $resp2->assertSessionHasErrors('evidence');
    }

    /**
     * 8. 1-star review with supporting evidence succeeds.
     */
    public function test_negative_rating_with_evidence_succeeds(): void
    {
        Notification::fake();

        $evidenceFile = UploadedFile::fake()->image('damaged_cotton.jpg', 600, 600);

        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 1,
            'review_text' => 'Wet bales delivered. Photos attached.',
            'evidence' => [$evidenceFile],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('ratings', [
            'reviewer_id' => $this->buyer->id,
            'target_id' => $this->farmer->id,
            'overall_rating' => 1,
        ]);

        $rating = Rating::where('target_id', $this->farmer->id)->first();
        $this->assertCount(1, $rating->evidence);

        Notification::assertSentTo($this->farmer, RatingReceivedNotification::class);
    }

    /**
     * 9. 3-star review without evidence is allowed.
     */
    public function test_neutral_and_positive_ratings_without_evidence_are_allowed(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 3,
            'review_text' => 'Fair quality, as expected.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('ratings', [
            'reviewer_id' => $this->buyer->id,
            'overall_rating' => 3,
        ]);
    }

    /**
     * 10. Invalid file types are rejected.
     */
    public function test_invalid_file_types_are_rejected(): void
    {
        $fakeExecutable = UploadedFile::fake()->create('malicious.exe', 100);

        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 2,
            'review_text' => 'Review with invalid file.',
            'evidence' => [$fakeExecutable],
        ]);

        $response->assertSessionHasErrors('evidence');
    }

    /**
     * 11. Rated party can submit Right of Reply response.
     */
    public function test_rated_party_can_submit_right_of_reply(): void
    {
        Notification::fake();

        $rating = Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 2,
            'review_text' => 'Delivery arrived slightly damp.',
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
        ]);

        $this->assertTrue($rating->canBeRespondedBy($this->farmer));
        $this->assertFalse($rating->canBeRespondedBy($this->otherUser));

        $response = $this->actingAs($this->farmer)->post(route('ratings.respond', $rating->id), [
            'response_text' => 'We have attached our farm-gate dispatch moisture slip showing compliant 8% moisture.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('rating_responses', [
            'rating_id' => $rating->id,
            'responder_id' => $this->farmer->id,
        ]);

        Notification::assertSentTo($this->buyer, RatingResponseNotification::class);
    }

    /**
     * 12. Rated party can dispute review, excluding it immediately from reputation calculations.
     */
    public function test_rated_party_can_dispute_review_and_exclude_from_reputation(): void
    {
        Notification::fake();

        $rating = Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 1,
            'review_text' => 'Contested claim.',
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
            'published_at' => now(),
        ]);

        $reputationService = app(ReputationCalculationService::class);
        $initialRep = $reputationService->calculateReputation(User::class, $this->farmer->id);
        $this->assertEquals(1, $initialRep['total_reviews']);

        // Farmer initiates formal dispute
        $response = $this->actingAs($this->farmer)->post(route('ratings.dispute', $rating->id), [
            'reason' => 'Factually incorrect batch photograph',
            'description' => 'The truck number photographed in the evidence belongs to another mandi lot.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('rating_disputes', [
            'rating_id' => $rating->id,
            'initiated_by' => $this->farmer->id,
            'status' => RatingDispute::STATUS_OPEN,
        ]);

        $rating->refresh();
        $this->assertEquals(Rating::STATUS_DISPUTED, $rating->status);

        // Reputation aggregate calculation MUST now exclude the disputed review
        $updatedRep = $reputationService->calculateReputation(User::class, $this->farmer->id);
        $this->assertEquals(0, $updatedRep['total_reviews']);
        $this->assertFalse($updatedRep['has_ratings']);

        Notification::assertSentTo($this->buyer, RatingDisputedNotification::class);
    }

    /**
     * 13. Admin can inspect, moderate review, and resolve dispute.
     */
    public function test_admin_can_moderate_review_and_resolve_dispute(): void
    {
        Notification::fake();

        $rating = Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 1,
            'status' => Rating::STATUS_DISPUTED,
            'is_verified' => true,
        ]);

        $dispute = RatingDispute::create([
            'rating_id' => $rating->id,
            'initiated_by' => $this->farmer->id,
            'reason' => 'Incorrect produce weight',
            'description' => 'Weighbridge slip proves full 1000 kg received.',
            'status' => RatingDispute::STATUS_OPEN,
        ]);

        // Admin resolves dispute in seller favor
        $response = $this->actingAs($this->admin)->post(route('admin.ratings.disputes.resolve', $dispute->id), [
            'decision' => 'resolved_seller',
            'resolution_notes' => 'Examined weighbridge official seal; seller claim verified.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $dispute->refresh();
        $this->assertEquals('resolved_seller', $dispute->status);

        $rating->refresh();
        $this->assertEquals(Rating::STATUS_REJECTED, $rating->status);

        // Moderation log preserved
        $this->assertDatabaseHas('rating_moderation_logs', [
            'rating_id' => $rating->id,
            'admin_id' => $this->admin->id,
            'new_status' => Rating::STATUS_REJECTED,
        ]);

        Notification::assertSentTo($this->buyer, DisputeResolvedNotification::class);
        Notification::assertSentTo($this->farmer, DisputeResolvedNotification::class);
    }

    /**
     * 14. Reputation calculation separates entity types (Farmer vs Lot).
     */
    public function test_farmer_reputation_and_lot_rating_remain_independent(): void
    {
        $reputationService = app(ReputationCalculationService::class);

        // Publish a 5-star rating for the Farmer
        Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 5,
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
            'published_at' => now(),
        ]);

        // Publish a 3-star rating for the Produce Lot
        Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => ProduceLot::class,
            'target_id' => $this->lot->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 3,
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
            'published_at' => now(),
        ]);

        $farmerRep = $reputationService->calculateReputation(User::class, $this->farmer->id);
        $lotRep = $reputationService->calculateReputation(ProduceLot::class, $this->lot->id);

        // Farmer score should be 5.0
        $this->assertEquals(1, $farmerRep['total_reviews']);
        $this->assertEquals(5.0, $farmerRep['average_rating']);

        // Lot score should be 3.0 (strictly separate!)
        $this->assertEquals(1, $lotRep['total_reviews']);
        $this->assertEquals(3.0, $lotRep['average_rating']);
    }

    /**
     * 15. Delivery evidence upload workflow.
     */
    public function test_delivery_handover_evidence_upload(): void
    {
        $deliverySlip = UploadedFile::fake()->image('weighbridge_slip.jpg', 800, 600);

        $response = $this->actingAs($this->buyer)->post(route('delivery-evidence.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'evidence_category' => 'delivery_condition',
            'notes' => 'Received 1000 kg Shankar-6 in undamaged gunny packaging.',
            'evidence_files' => [$deliverySlip],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('delivery_evidences', [
            'transaction_id' => $this->completedOrder->id,
            'uploaded_by' => $this->buyer->id,
            'evidence_category' => 'delivery_condition',
        ]);
    }

    /**
     * 16. Security SEC-02: Unauthenticated guest cannot submit ratings.
     */
    public function test_unauthenticated_guest_cannot_submit_rating(): void
    {
        $response = $this->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 5,
        ]);

        $response->assertRedirect(route('login'));
    }

    /**
     * 17. Business Logic BIZ-01: Premature rating attempt before actual delivery is rejected.
     */
    public function test_premature_rating_attempt_before_delivery_is_rejected(): void
    {
        $dispatchedOrder = PurchaseOrder::create([
            'po_number' => 'PO-TEST-DISPATCHED',
            'buyer_id' => $this->buyer->id,
            'seller_user_id' => $this->farmer->id,
            'seller_type' => 'farmer',
            'item_type' => 'produce',
            'produce_lot_id' => $this->lot->id,
            'item_description' => 'Shankar-6 Cotton (In Transit)',
            'quantity' => 1000,
            'unit' => 'kg',
            'unit_price' => 75.00,
            'subtotal' => 75000.00,
            'total_amount' => 75000.00,
            'delivery_address' => 'Plot 42, GIDC Sanand, Ahmedabad',
            'delivery_district' => 'Ahmedabad',
            'status' => PurchaseOrder::STATUS_DISPATCHED,
            'payment_status' => PurchaseOrder::PAYMENT_ESCROW_HELD,
        ]);

        $this->assertFalse($dispatchedOrder->isCompletedForRating());

        $response = $this->actingAs($this->buyer)->get(route('ratings.create', [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $dispatchedOrder->id,
        ]));

        $response->assertSessionHas('error');
    }

    /**
     * 18. Security SEC-03: Dispute counter-evidence rejects unauthorized MIME types.
     */
    public function test_dispute_counter_evidence_rejects_unallowed_file_types(): void
    {
        $rating = Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 2,
            'review_text' => 'Quality dispute test.',
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
        ]);

        $fakeScript = UploadedFile::fake()->create('exploit.html', 50, 'text/html');

        $response = $this->actingAs($this->farmer)->post(route('ratings.dispute', $rating->id), [
            'reason' => 'Dispute reason',
            'description' => 'Valid detailed description for dispute.',
            'counter_evidence' => $fakeScript,
        ]);

        $response->assertSessionHasErrors('counter_evidence');
    }

    /**
     * 19. Security SEC-01: Evidence streaming authorizes transaction parties and denies strangers.
     */
    public function test_evidence_streaming_authorizes_parties_and_rejects_unauthorized_users(): void
    {
        Storage::fake('local');

        $evidenceFile = UploadedFile::fake()->image('test_evidence.jpg');
        $storedPath = $evidenceFile->store('rating_evidence/999', 'local');

        $rating = Rating::create([
            'reviewer_id' => $this->buyer->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'transaction_type' => PurchaseOrder::class,
            'transaction_id' => $this->completedOrder->id,
            'overall_rating' => 1,
            'status' => Rating::STATUS_PUBLISHED,
            'is_verified' => true,
        ]);

        $evidence = RatingEvidence::create([
            'rating_id' => $rating->id,
            'uploaded_by' => $this->buyer->id,
            'evidence_type' => 'photo',
            'storage_disk' => 'local',
            'storage_path' => $storedPath,
            'original_filename' => 'test_evidence.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
        ]);

        // Authorized: Reviewer (Buyer) can stream
        $resBuyer = $this->actingAs($this->buyer)->get(route('ratings.evidence.show', $evidence->id));
        $resBuyer->assertOk();

        // Authorized: Rated party (Farmer) can stream
        $resFarmer = $this->actingAs($this->farmer)->get(route('ratings.evidence.show', $evidence->id));
        $resFarmer->assertOk();

        // Authorized: Admin can stream
        $resAdmin = $this->actingAs($this->admin)->get(route('ratings.evidence.show', $evidence->id));
        $resAdmin->assertOk();

        // Forbidden: Unrelated user cannot stream
        $resStranger = $this->actingAs($this->otherUser)->get(route('ratings.evidence.show', $evidence->id));
        $resStranger->assertForbidden();
    }

    /**
     * 20. Lifecycle OPS-01: Negative reviews (<= 2 stars) enter pending moderation.
     */
    public function test_negative_rating_enters_pending_moderation(): void
    {
        Storage::fake('local');
        $evidenceFile = UploadedFile::fake()->image('defect.jpg');

        $response = $this->actingAs($this->buyer)->post(route('ratings.store'), [
            'transaction_type' => 'purchase_order',
            'transaction_id' => $this->completedOrder->id,
            'target_type' => User::class,
            'target_id' => $this->farmer->id,
            'overall_rating' => 2,
            'review_text' => 'Quality was not as specified in lot grading.',
            'evidence' => [$evidenceFile],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $rating = Rating::where('target_id', $this->farmer->id)->where('overall_rating', 2)->first();
        $this->assertNotNull($rating);
        $this->assertEquals(Rating::STATUS_PENDING_MODERATION, $rating->status);
        $this->assertNull($rating->published_at);

        // Reputation calculation service MUST exclude pending moderation reviews
        $reputationService = app(ReputationCalculationService::class);
        $rep = $reputationService->calculateReputation(User::class, $this->farmer->id);
        $this->assertEquals(0, $rep['total_reviews']);
    }
}
