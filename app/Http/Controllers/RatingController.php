<?php

namespace App\Http\Controllers;

use App\Models\ProduceLot;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Rating;
use App\Models\RatingCategory;
use App\Models\RatingDispute;
use App\Models\RatingEvidence;
use App\Models\RatingReport;
use App\Models\RatingResponse;
use App\Models\RatingScore;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\RatingDisputedNotification;
use App\Notifications\RatingReceivedNotification;
use App\Notifications\RatingReportedNotification;
use App\Notifications\RatingResponseNotification;
use App\Services\Rating\EvidenceUploadService;
use App\Services\Rating\ReputationCalculationService;
use App\Services\Rating\TransactionVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RatingController extends Controller
{
    public function __construct(
        protected TransactionVerificationService $verificationService,
        protected ReputationCalculationService $reputationService,
        protected EvidenceUploadService $uploadService
    ) {}

    protected function getActiveUser(): User
    {
        $user = Auth::user();
        if ($user) {
            return $user;
        }

        abort(401, 'Authentication required to submit or manage ratings.');
    }

    /**
     * Show rating creation form for a specific completed transaction.
     */
    public function create(Request $request)
    {
        $user = $this->getActiveUser();

        $transactionType = $request->query('transaction_type');
        $transactionId = $request->query('transaction_id');
        $targetType = $request->query('target_type');
        $targetId = $request->query('target_id');

        if (! $transactionType || ! $transactionId) {
            return redirect()->route('orders.index')
                ->with('error', 'A valid completed transaction reference is required to submit a rating.');
        }

        $transaction = $this->verificationService->resolveTransaction($transactionType, $transactionId);

        if (! $this->verificationService->isTransactionCompleted($transaction)) {
            return redirect()->back()
                ->with('error', 'Ratings can only be submitted for completed or delivered transactions.');
        }

        $eligibleTargets = $this->verificationService->getEligibleTargets($user, $transaction);

        if (empty($eligibleTargets)) {
            return redirect()->back()
                ->with('error', 'You are not eligible to rate any entities for this transaction.');
        }

        // Determine active target to rate
        $selectedTarget = null;
        if ($targetType && $targetId) {
            foreach ($eligibleTargets as $t) {
                if ($t['type'] === $targetType && (int) $t['id'] === (int) $targetId) {
                    $selectedTarget = $t;
                    break;
                }
            }
        }

        if (! $selectedTarget) {
            $selectedTarget = $eligibleTargets[0];
        }

        if ($selectedTarget['already_rated']) {
            return redirect()->back()
                ->with('error', 'You have already submitted a verified review for this entity on this transaction.');
        }

        $entityCategory = $selectedTarget['entity_category'];
        $categories = RatingCategory::where('entity_type', $entityCategory)
            ->where('is_active', true)
            ->get();

        $predefinedReasons = $this->getPredefinedReasonsForEntity($entityCategory);

        return view('pages.rating-create', compact(
            'transaction',
            'transactionType',
            'transactionId',
            'eligibleTargets',
            'selectedTarget',
            'categories',
            'predefinedReasons',
            'user'
        ));
    }

    /**
     * Store submitted rating.
     */
    public function store(Request $request)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'transaction_type' => 'required|string',
            'transaction_id' => 'required|integer',
            'target_type' => 'required|string',
            'target_id' => 'required|integer',
            'overall_rating' => 'required|integer|min:1|max:5',
            'review_text' => 'nullable|string|max:2000',
            'category_scores' => 'nullable|array',
            'category_scores.*' => 'nullable|integer|min:1|max:5',
            'predefined_reasons' => 'nullable|array',
            'predefined_reasons.*' => 'nullable|string|max:128',
            'evidence' => 'nullable|array|max:5',
            'evidence.*' => 'nullable|file|max:15360', // max 15MB
        ]);

        $transaction = $this->verificationService->resolveTransaction(
            $validated['transaction_type'],
            $validated['transaction_id']
        );

        // Enforce transaction verification and anti-self-rating / anti-duplicate
        $this->verificationService->validateEligibility(
            $user,
            $transaction,
            $validated['target_type'],
            $validated['target_id']
        );

        $overallRating = (int) $validated['overall_rating'];

        // Strict Evidence Enforcement: 1 or 2 stars MUST have at least one valid evidence file
        $hasEvidenceFiles = $request->hasFile('evidence') && count($request->file('evidence')) > 0;
        if ($overallRating <= 2 && ! $hasEvidenceFiles) {
            throw ValidationException::withMessages([
                'evidence' => ['Supporting evidence (photographs or inspection documents) is strictly required for 1-star and 2-star ratings.'],
            ]);
        }

        // Determine initial status: 1-2 star reviews enter moderation verification workflow
        $initialStatus = $overallRating <= 2 ? Rating::STATUS_PENDING_MODERATION : Rating::STATUS_PUBLISHED;
        $publishedAt = $initialStatus === Rating::STATUS_PUBLISHED ? now() : null;

        $rating = DB::transaction(function () use ($user, $validated, $overallRating, $initialStatus, $publishedAt, $request) {
            $rating = Rating::create([
                'reviewer_id' => $user->id,
                'target_type' => $validated['target_type'],
                'target_id' => $validated['target_id'],
                'transaction_type' => get_class($this->verificationService->resolveTransaction($validated['transaction_type'], $validated['transaction_id'])),
                'transaction_id' => $validated['transaction_id'],
                'overall_rating' => $overallRating,
                'review_text' => $validated['review_text'] ?? null,
                'status' => $initialStatus,
                'is_verified' => true,
                'predefined_reasons' => $validated['predefined_reasons'] ?? null,
                'published_at' => $publishedAt,
            ]);

            // Save individual category scores
            if (! empty($validated['category_scores'])) {
                foreach ($validated['category_scores'] as $catId => $score) {
                    if ($score >= 1 && $score <= 5) {
                        RatingScore::create([
                            'rating_id' => $rating->id,
                            'rating_category_id' => $catId,
                            'score' => (int) $score,
                        ]);
                    }
                }
            }

            // Save uploaded evidence files if provided
            if ($request->hasFile('evidence')) {
                $this->uploadService->storeRatingEvidence($rating, $user, $request->file('evidence'));
            }

            return $rating;
        });

        // Invalidate reputation cache for target
        $this->reputationService->clearCache($validated['target_type'], $validated['target_id']);

        // Send notification to the rated counterparty
        $this->notifyRatedParty($rating);

        $flashMessage = $rating->status === Rating::STATUS_PENDING_MODERATION
            ? 'Thank you. Your review and supporting evidence have been submitted and placed in queue for verification prior to public publication.'
            : 'Thank you! Your verified transaction rating and evidence have been recorded.';

        return redirect()->route('orders.show', $validated['transaction_id'])
            ->with('success', $flashMessage);
    }

    /**
     * Submit Right of Reply response.
     */
    public function respond(Request $request, Rating $rating)
    {
        $user = $this->getActiveUser();

        if (! $rating->canBeRespondedBy($user)) {
            return redirect()->back()
                ->with('error', 'You are not authorized to respond to this rating or a response already exists.');
        }

        $validated = $request->validate([
            'response_text' => 'required|string|min:5|max:1500',
        ]);

        $response = RatingResponse::create([
            'rating_id' => $rating->id,
            'responder_id' => $user->id,
            'response_text' => $validated['response_text'],
        ]);

        // Notify reviewer
        if ($rating->reviewer) {
            $rating->reviewer->notify(new RatingResponseNotification($rating, $response));
        }

        $this->reputationService->clearCache($rating->target_type, $rating->target_id);

        return redirect()->back()->with('success', 'Your official response has been published alongside the review.');
    }

    /**
     * Formally dispute a review.
     */
    public function dispute(Request $request, Rating $rating)
    {
        $user = $this->getActiveUser();

        if (! $rating->canBeDisputedBy($user)) {
            return redirect()->back()
                ->with('error', 'You cannot dispute this review or a dispute is already open.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:128',
            'description' => 'required|string|min:10|max:2000',
            'counter_evidence' => 'nullable|file|mimes:jpeg,jpg,png,webp,pdf|max:15360',
        ]);

        $counterPath = null;
        if ($request->hasFile('counter_evidence')) {
            $file = $request->file('counter_evidence');
            $counterPath = $file->store('dispute_evidence/'.$rating->id, 'local');
        }

        $dispute = DB::transaction(function () use ($rating, $user, $validated, $counterPath) {
            $dispute = RatingDispute::create([
                'rating_id' => $rating->id,
                'initiated_by' => $user->id,
                'reason' => $validated['reason'],
                'description' => $validated['description'],
                'status' => RatingDispute::STATUS_OPEN,
                'counter_evidence_path' => $counterPath,
            ]);

            // Set rating to disputed
            $rating->update(['status' => Rating::STATUS_DISPUTED]);

            return $dispute;
        });

        // Immediately exclude from reputation calculations
        $this->reputationService->clearCache($rating->target_type, $rating->target_id);

        // Notify reviewer
        if ($rating->reviewer) {
            $rating->reviewer->notify(new RatingDisputedNotification($rating, $dispute));
        }

        // Notify administrators regarding the active dispute
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new RatingDisputedNotification($rating, $dispute));
        }

        return redirect()->back()->with('success', 'Your formal dispute has been submitted for administrator review. The rating has been placed under investigation.');
    }

    /**
     * Report an abusive or suspicious review.
     */
    public function report(Request $request, Rating $rating)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'reason' => 'required|string|max:128',
            'description' => 'nullable|string|max:1000',
        ]);

        if (RatingReport::where('rating_id', $rating->id)->where('reported_by', $user->id)->exists()) {
            return redirect()->back()->withErrors([
                'reason' => 'You have already reported this review.',
            ]);
        }

        $report = RatingReport::create([
            'rating_id' => $rating->id,
            'reported_by' => $user->id,
            'reason' => $validated['reason'],
            'description' => $validated['description'] ?? null,
            'status' => 'pending',
        ]);

        // Notify administrators of the reported review
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new RatingReportedNotification($rating, $report));
        }

        return redirect()->back()->with('success', 'Thank you for reporting this review. Our moderation team will review it.');
    }

    /**
     * Securely stream rating evidence to authorized parties.
     */
    public function streamEvidence(Request $request, RatingEvidence $evidence)
    {
        $user = $this->getActiveUser();
        $rating = $evidence->rating;

        // Verify authorization: User must be reviewer, rated entity, admin, or party to underlying transaction
        $isAuthorized = $user->isAdmin()
            || (int) $user->id === (int) $rating->reviewer_id
            || ($rating->target_type === User::class && (int) $user->id === (int) $rating->target_id)
            || ($rating->target_type === SupplierOrganization::class
                && SupplierMember::where('supplier_organization_id', $rating->target_id)
                    ->where('user_id', $user->id)
                    ->exists());

        if (! $isAuthorized && $rating->transaction) {
            $tx = $rating->transaction;
            if ($tx instanceof PurchaseOrder) {
                $isAuthorized = (int) $user->id === (int) $tx->buyer_id || (int) $user->id === (int) $tx->seller_user_id;
            }
        }

        if (! $isAuthorized) {
            abort(403, 'You are not authorized to view this rating evidence.');
        }

        $filePath = str_replace('storage/', '', $evidence->storage_path);
        $disk = Storage::disk('local')->exists($filePath) ? 'local' : (Storage::disk('public')->exists($filePath) ? 'public' : null);

        if (! $disk) {
            abort(404, 'Evidence file not found.');
        }

        return Storage::disk($disk)->response($filePath, $evidence->original_filename ?: null, [
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Securely stream dispute counter-evidence to authorized parties.
     */
    public function streamCounterEvidence(Request $request, RatingDispute $dispute)
    {
        $user = $this->getActiveUser();
        $rating = $dispute->rating;

        $isAuthorized = $user->isAdmin()
            || (int) $user->id === (int) $dispute->initiated_by
            || (int) $user->id === (int) $rating->reviewer_id;

        if (! $isAuthorized) {
            abort(403, 'You are not authorized to view this dispute counter-evidence.');
        }

        if (! $dispute->counter_evidence_path) {
            abort(404, 'Counter-evidence file not attached.');
        }

        $filePath = str_replace('storage/', '', $dispute->counter_evidence_path);
        $disk = Storage::disk('local')->exists($filePath) ? 'local' : (Storage::disk('public')->exists($filePath) ? 'public' : null);

        if (! $disk) {
            abort(404, 'Counter-evidence file not found.');
        }

        return Storage::disk($disk)->response($filePath, null, [
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Notify the rated party about the received review.
     */
    protected function notifyRatedParty(Rating $rating): void
    {
        $targetUser = null;

        if ($rating->target_type === User::class || $rating->target_type === 'App\Models\User') {
            $targetUser = User::find($rating->target_id);
        } elseif ($rating->target_type === ProduceLot::class || $rating->target_type === 'App\Models\ProduceLot') {
            $lot = ProduceLot::find($rating->target_id);
            $targetUser = $lot?->farmer;
        } elseif ($rating->target_type === SupplierOrganization::class || $rating->target_type === 'App\Models\SupplierOrganization') {
            $org = SupplierOrganization::find($rating->target_id);
            $targetUser = $org?->users()->first();
        } elseif ($rating->target_type === Product::class || $rating->target_type === 'App\Models\Product') {
            $product = Product::find($rating->target_id);
            $targetUser = $product?->supplierOrganization?->users()->first();
        }

        if ($targetUser && $targetUser->id !== $rating->reviewer_id) {
            $targetUser->notify(new RatingReceivedNotification($rating));
        }
    }

    /**
     * Get suggested predefined reasons by entity category.
     */
    protected function getPredefinedReasonsForEntity(string $entityCategory): array
    {
        return match ($entityCategory) {
            'produce_lot' => [
                'Rotten or damaged produce',
                'Incorrect grade received',
                'Incorrect net weight quantity',
                'Wilting / poor freshness',
                'Damaged bags / crates',
                'Listing description mismatch',
                'Late arrival at Mandi',
            ],
            'farmer' => [
                'Excellent produce quality',
                'Accurate harvest weight',
                'Careful packaging and loading',
                'Discrepancy in declared quality',
                'Punctual harvest dispatch',
                'Clear and responsive communication',
            ],
            'buyer' => [
                'Prompt escrow / payment release',
                'Punctual truck arrival for pickup',
                'Professional and courteous conduct',
                'Delayed payment settlement',
                'Unilateral changes to agreed price',
                'Failure to collect on agreed date',
            ],
            'supplier' => [
                'Genuine certified manufacturer inputs',
                'Prompt delivery dispatch',
                'Transparent pricing and tax invoice',
                'Damaged or leaky packaging',
                'Suspected counterfeit / unsealed product',
                'Late dispatch schedule',
            ],
            'product' => [
                'High field efficacy / visible yield gain',
                'Durable, tamper-proof packaging',
                'Poor field results compared to specs',
                'Defective container or nozzle',
                'Misleading application instructions',
                'Excellent value for money',
            ],
            default => [
                'Transaction terms satisfied',
                'Quality as described',
                'Delivery issues experienced',
            ],
        };
    }
}
