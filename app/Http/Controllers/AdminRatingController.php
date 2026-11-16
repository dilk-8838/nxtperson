<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\RatingDispute;
use App\Models\RatingModerationLog;
use App\Models\RatingReport;
use App\Models\User;
use App\Notifications\DisputeResolvedNotification;
use App\Services\Rating\ReputationCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminRatingController extends Controller
{
    public function __construct(
        protected ReputationCalculationService $reputationService
    ) {}

    protected function getActiveAdmin(): User
    {
        $user = Auth::user();
        if ($user && $user->isAdmin()) {
            return $user;
        }

        abort(403, 'Administrator privileges required.');
    }

    /**
     * Display rating moderation dashboard with filters and metrics.
     */
    public function index(Request $request)
    {
        $admin = $this->getActiveAdmin();

        $query = Rating::with([
            'reviewer',
            'scores.category',
            'evidence',
            'response.responder',
            'activeDispute.initiator',
            'reports',
        ])->orderBy('created_at', 'desc');

        // Status Filter
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        // Score Filter
        if ($request->filled('score')) {
            $query->where('overall_rating', (int) $request->input('score'));
        }

        // Entity Category Filter
        if ($request->filled('entity_type') && $request->input('entity_type') !== 'all') {
            $type = $request->input('entity_type');
            if ($type === 'produce_lot') {
                $query->where('target_type', 'like', '%ProduceLot%');
            } elseif ($type === 'supplier') {
                $query->where('target_type', 'like', '%SupplierOrganization%');
            } elseif ($type === 'product') {
                $query->where('target_type', 'like', '%Product%');
            } elseif ($type === 'farmer') {
                $query->where('target_type', 'like', '%User%')
                    ->whereHasMorph('target', [User::class], fn ($q) => $q->where('role', 'farmer'));
            } elseif ($type === 'buyer') {
                $query->where('target_type', 'like', '%User%')
                    ->whereHasMorph('target', [User::class], fn ($q) => $q->where('role', 'buyer'));
            }
        }

        // Has Evidence Filter
        if ($request->boolean('has_evidence')) {
            $query->has('evidence');
        }

        $ratings = $query->paginate(15)->withQueryString();

        // Platform-wide Statistics
        $totalRatings = Rating::count();
        $publishedRatings = Rating::where('status', Rating::STATUS_PUBLISHED)->count();
        $avgScore = $publishedRatings > 0 ? round((float) Rating::where('status', Rating::STATUS_PUBLISHED)->avg('overall_rating'), 2) : 0.0;
        $pendingCount = Rating::where('status', Rating::STATUS_PENDING_MODERATION)->count();
        $disputedCount = Rating::where('status', Rating::STATUS_DISPUTED)->count();
        $openDisputesCount = RatingDispute::whereIn('status', ['open', 'under_investigation'])->count();
        $reportedCount = RatingReport::where('status', 'pending')->count();

        $stats = [
            'total' => $totalRatings,
            'published' => $publishedRatings,
            'average_rating' => $avgScore,
            'pending_moderation' => $pendingCount,
            'disputed' => $disputedCount,
            'open_disputes' => $openDisputesCount,
            'reported' => $reportedCount,
        ];

        return view('pages.admin-ratings-index', compact('ratings', 'stats', 'admin'));
    }

    /**
     * Show detailed rating record with evidence gallery, disputes, and audit history.
     */
    public function show(Rating $rating)
    {
        $admin = $this->getActiveAdmin();

        $rating->load([
            'reviewer',
            'scores.category',
            'evidence',
            'response.responder',
            'disputes.initiator',
            'disputes.resolver',
            'moderationLogs.admin',
            'reports.reporter',
        ]);

        return view('pages.admin-rating-show', compact('rating', 'admin'));
    }

    /**
     * Execute moderation action (Approve, Reject, Hide, Restore).
     */
    public function moderate(Request $request, Rating $rating)
    {
        $admin = $this->getActiveAdmin();

        $validated = $request->validate([
            'action' => 'required|string|in:approve,reject,hide,restore',
            'notes' => 'nullable|string|max:1000',
        ]);

        $previousStatus = $rating->status;
        $newStatus = match ($validated['action']) {
            'approve', 'restore' => Rating::STATUS_PUBLISHED,
            'reject' => Rating::STATUS_REJECTED,
            'hide' => Rating::STATUS_UNDER_REVIEW,
        };

        DB::transaction(function () use ($rating, $admin, $validated, $previousStatus, $newStatus) {
            $rating->update([
                'status' => $newStatus,
                'published_at' => ($newStatus === Rating::STATUS_PUBLISHED && ! $rating->published_at) ? now() : $rating->published_at,
            ]);

            RatingModerationLog::create([
                'rating_id' => $rating->id,
                'admin_id' => $admin->id,
                'action' => $validated['action'],
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'notes' => $validated['notes'] ?? 'Action performed by administrator.',
            ]);
        });

        $this->reputationService->clearCache($rating->target_type, $rating->target_id);

        return redirect()->back()->with('success', "Review #{$rating->id} marked as {$newStatus}.");
    }

    /**
     * Resolve a formal dispute.
     */
    public function resolveDispute(Request $request, RatingDispute $dispute)
    {
        $admin = $this->getActiveAdmin();

        $validated = $request->validate([
            'decision' => 'required|string|in:resolved_reviewer,resolved_seller',
            'resolution_notes' => 'required|string|min:10|max:2000',
        ]);

        $rating = $dispute->rating;
        $previousStatus = $rating->status;

        $newRatingStatus = $validated['decision'] === 'resolved_seller'
            ? Rating::STATUS_REJECTED
            : Rating::STATUS_PUBLISHED;

        DB::transaction(function () use ($dispute, $rating, $admin, $validated, $previousStatus, $newRatingStatus) {
            $dispute->update([
                'status' => $validated['decision'],
                'resolution_notes' => $validated['resolution_notes'],
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $rating->update([
                'status' => $newRatingStatus,
            ]);

            RatingModerationLog::create([
                'rating_id' => $rating->id,
                'admin_id' => $admin->id,
                'action' => 'dispute_resolved_'.$validated['decision'],
                'previous_status' => $previousStatus,
                'new_status' => $newRatingStatus,
                'notes' => $validated['resolution_notes'],
            ]);
        });

        $this->reputationService->clearCache($rating->target_type, $rating->target_id);

        // Notify both parties of the decision
        $outcomeText = $validated['decision'] === 'resolved_seller'
            ? 'Resolved in seller/rated party favor (review excluded from platform scores).'
            : 'Resolved in reviewer favor (review upheld with verified evidence).';

        if ($rating->reviewer) {
            $rating->reviewer->notify(new DisputeResolvedNotification($rating, $dispute, $outcomeText));
        }

        if ($dispute->initiator && $dispute->initiator->id !== $rating->reviewer_id) {
            $dispute->initiator->notify(new DisputeResolvedNotification($rating, $dispute, $outcomeText));
        }

        return redirect()->back()->with('success', "Dispute #{$dispute->id} marked as {$validated['decision']}.");
    }
}
