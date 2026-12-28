<?php

namespace App\Http\Controllers;

use App\Models\Advisory;
use App\Models\Crop;
use App\Services\Advisory\CropAdvisoryEngineInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class AdvisoryController extends Controller
{
    protected CropAdvisoryEngineInterface $advisoryEngine;

    public function __construct(CropAdvisoryEngineInterface $advisoryEngine)
    {
        $this->advisoryEngine = $advisoryEngine;
    }

    /**
     * Display the advisory hub with diagnostic submission form and recent cases.
     */
    public function index()
    {
        $crops = Crop::where('is_active', true)->orderBy('en_name')->get();
        $user = Auth::user();
        $recentAdvisories = $user
            ? Advisory::where('farmer_phone', $user->phone)->orderBy('created_at', 'desc')->take(6)->get()
            : collect();

        return view('pages.advisory-hub', compact('crops', 'recentAdvisories'));
    }

    /**
     * Store a newly created crop advisory request and run AI diagnosis.
     */
    public function store(Request $request)
    {
        $request->validate([
            'crop_slug' => 'required|string|exists:crops,slug',
            'issue_description' => 'required|string|min:5|max:1000',
            'symptom_key' => 'nullable|string|max:50',
            'farmer_name' => 'nullable|string|max:100',
            'farmer_phone' => 'nullable|string|max:20',
            'farmer_district' => 'nullable|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $user = Auth::user();
        $isDemoAllowed = ! app()->isProduction() && config('app.env') !== 'production' && config('app.demo_mode', false);
        if (! $user && ! $isDemoAllowed) {
            $request->validate([
                'farmer_name' => 'required|string|max:100',
                'farmer_phone' => 'required|string|max:20',
                'farmer_district' => 'nullable|string|max:100',
            ]);
        }

        $cropSlug = $request->input('crop_slug');
        $symptomKey = $request->input('symptom_key');

        // Fallback default symptom detection from description if not selected
        if (empty($symptomKey)) {
            $desc = strtolower($request->input('issue_description'));
            if (str_contains($desc, 'bollworm') || str_contains($desc, 'hole') || str_contains($desc, 'worm')) {
                $symptomKey = 'bollworm';
            } elseif (str_contains($desc, 'curl') || str_contains($desc, 'yellow') || str_contains($desc, 'wrinkle')) {
                $symptomKey = 'curl';
            } elseif (str_contains($desc, 'blight') || str_contains($desc, 'spot') || str_contains($desc, 'rot')) {
                $symptomKey = 'blight';
            } elseif (str_contains($desc, 'rust') || str_contains($desc, 'pustule')) {
                $symptomKey = 'rust';
            } else {
                $symptomKey = 'stress';
            }
        }

        // Handle leaf image upload with strict type check and randomized filename
        $imagePath = null;
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $file = $request->file('image');
            $safeExt = in_array(strtolower($file->extension()), ['jpg', 'jpeg', 'png', 'webp']) ? strtolower($file->extension()) : 'jpg';
            $filename = 'adv_'.time().'_'.Str::random(16).'.'.$safeExt;
            $targetDir = public_path('uploads'.DIRECTORY_SEPARATOR.'advisories');
            if (! file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            try {
                $file->move($targetDir, $filename);
            } catch (\Throwable $e) {
                @copy($file->getPathname(), $targetDir.DIRECTORY_SEPARATOR.$filename);
            }
            $imagePath = 'uploads/advisories/'.$filename;
        }

        // Run diagnosis through modular engine
        $diagnosis = $this->advisoryEngine->diagnose($cropSlug, $symptomKey, $imagePath);

        // Generate clean ticket number
        $ticketNumber = 'NX-'.strtoupper(substr($cropSlug, 0, 3)).'-'.date('Ymd').'-'.rand(1000, 9999);

        // Farmer identity (from authenticated session or explicit input; demo defaults only in non-prod demo mode)
        $farmerName = $user ? $user->name : ($request->input('farmer_name') ?: ($isDemoAllowed ? 'Suresh Patel (Demo Farmer)' : null));
        $farmerPhone = $user ? $user->phone : ($request->input('farmer_phone') ?: ($isDemoAllowed ? '9876543210' : null));
        $farmerDistrict = $user ? ($user->district ?: 'Rajkot') : ($request->input('farmer_district') ?: 'Rajkot');

        $isAiAvailable = (bool) ($diagnosis['is_available'] ?? true);

        $advisory = Advisory::create([
            'ticket_number' => $ticketNumber,
            'crop_slug' => $cropSlug,
            'farmer_id' => $user?->id,
            'farmer_name' => $farmerName,
            'farmer_phone' => $farmerPhone,
            'farmer_district' => $farmerDistrict,
            'issue_description' => $request->input('issue_description'),
            'image_path' => $imagePath,
            'symptom_key' => $symptomKey,
            'ai_diagnosis_title' => $isAiAvailable ? $diagnosis['title'] : 'Pending Agronomist Review (AI Unavailable)',
            'ai_diagnosis_description' => $diagnosis['description'],
            'ai_recommended_solution' => $isAiAvailable ? $diagnosis['solution'] : 'Automated recommendation unavailable; case queued for authorized agronomist review.',
            'ai_confidence' => $isAiAvailable ? ($diagnosis['confidence'] ?? '94% Confidence') : 'N/A (Pending Review)',
            'status' => $isAiAvailable ? 'ai_analyzed' : 'pending_agronomist',
            'assigned_agronomist' => null,
            'agronomist_notes' => null,
            'is_demonstration' => $isAiAvailable ? (bool) ($diagnosis['is_demonstration'] ?? true) : false,
        ]);

        $signedUrl = app(\App\Services\TrackingTokenService::class)->issueSignedUrl(
            'advisory.show',
            ['ticket' => $advisory->ticket_number],
            (int) ($advisory->tracking_token_generation ?? 1),
            now()->addDays(30)
        );

        return redirect($signedUrl)
            ->with('tracking_url', $signedUrl)
            ->with('success', "Advisory ticket #{$advisory->ticket_number} created successfully. Save this private signed tracking link.");
    }

    /**
     * Display a specific advisory ticket and diagnostic report.
     */
    public function show(Request $request, string $ticketNumber)
    {
        $advisory = Advisory::where('ticket_number', $ticketNumber)->firstOrFail();

        $hasValidToken = app(\App\Services\TrackingTokenService::class)->isValidRequest(
            $request,
            'advisory',
            $advisory->ticket_number,
            (int) ($advisory->tracking_token_generation ?? 1)
        );

        if (! $hasValidToken) {
            $user = Auth::user();
            if ($user && $user->isSuspended()) {
                abort(403, 'Your account is suspended.');
            }
            $isOwner = $user && (
                $advisory->farmer_id !== null
                    ? (int) $advisory->farmer_id === (int) $user->id
                    : ($user->phone && $advisory->farmer_phone === $user->phone)
            );
            $isScopedStaff = $user && $this->isAssignedOfficerOrOrgAdmin($user, $advisory->assigned_officer_id, $advisory->organization_type, $advisory->organization_id);
            $isAdmin = $user && $user->isAdmin();

            if (! $isOwner && ! $isScopedStaff && ! $isAdmin) {
                abort(403, 'A valid signed tracking token or authorized account is required to view this advisory.');
            }

            if ($isAdmin) {
                Log::info('audit.advisory.admin_view', [
                    'admin_id' => $user->id,
                    'advisory_id' => $advisory->id,
                    'ticket_number' => $advisory->ticket_number,
                ]);
            }
        }

        $crop = Crop::where('slug', $advisory->crop_slug)->first();

        return view('pages.advisory-detail', compact('advisory', 'crop'));
    }

    protected function isAssignedOfficerOrOrgAdmin(\App\Models\User $user, ?int $assignedOfficerId, ?string $orgType, ?int $orgId): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        if ($assignedOfficerId !== null && (int) $assignedOfficerId === (int) $user->id) {
            return true;
        }

        if ($orgId === null || $orgType === null) {
            return false;
        }

        return match ($orgType) {
            'fpo', 'fpo_organization' => $user->fpoOrganizations()
                ->where('fpo_organizations.id', $orgId)
                ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_fpo', ['admin', 'ceo', 'board_director'])
                ->exists(),
            'buyer', 'buyer_organization' => $user->buyerOrganizations()
                ->where('buyer_organizations.id', $orgId)
                ->where('buyer_organizations.status', \App\Models\BuyerOrganization::STATUS_ACTIVE)
                ->wherePivotIn('role_in_org', ['owner', 'admin'])
                ->exists(),
            'supplier', 'supplier_organization' => $user->supplierOrganizations()
                ->where('supplier_organizations.id', $orgId)
                ->where('supplier_organizations.verification_status', '!=', \App\Models\SupplierOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_org', ['owner', 'admin'])
                ->exists(),
            default => false,
        };
    }

    /**
     * Escalate an advisory ticket to an agronomist.
     */
    public function escalate(Request $request, string $ticketNumber)
    {
        $user = Auth::user() ?? abort(401, 'Authentication required to escalate an advisory.');
        if ($user->isSuspended()) {
            abort(403, 'Your account is suspended.');
        }

        $advisory = Advisory::where('ticket_number', $ticketNumber)->firstOrFail();

        $isOwner = $advisory->farmer_id !== null
            ? (int) $advisory->farmer_id === (int) $user->id
            : ($user->phone && $advisory->farmer_phone === $user->phone);
        $isScopedStaff = $this->isAssignedOfficerOrOrgAdmin($user, $advisory->assigned_officer_id, $advisory->organization_type, $advisory->organization_id);
        $isAdmin = $user->isAdmin();

        if (! $isOwner && ! $isScopedStaff && ! $isAdmin) {
            abort(403, 'You are not authorized to escalate this advisory ticket.');
        }

        if (! in_array($advisory->status, ['ai_analyzed', 'analyzed'], true)) {
            return redirect()->route('advisory.show', $advisory->ticket_number)
                ->with('info', 'This advisory ticket has already been escalated or resolved.');
        }

        if ($isAdmin) {
            Log::info('audit.advisory.admin_escalate', [
                'admin_id' => $user->id,
                'advisory_id' => $advisory->id,
                'ticket_number' => $advisory->ticket_number,
            ]);
        }

        $agronomists = [
            'cotton' => 'Demonstration Agronomic Consultant (Cotton & Pest Management)',
            'potato' => 'Demonstration Plant Pathologist (Tuber Diseases Desk)',
            'banana' => 'Demonstration Agronomist (Horticulture Support)',
            'chilli' => 'Demonstration Crop Protection Specialist (Spices Hub)',
            'rice' => 'Demonstration Paddy Specialist (Cereal Health)',
            'grain' => 'Demonstration Wheat & Grain Agronomist',
            'tomato' => 'Demonstration Vegetable Agronomic Consultant',
            'cauliflower' => 'Demonstration Cruciferous Crop Specialist',
        ];

        $assigned = $agronomists[$advisory->crop_slug] ?? 'Demonstration Senior Agronomist';

        $advisory->update([
            'status' => 'escalated',
            'assigned_agronomist' => $assigned,
            'agronomist_notes' => 'Ticket triaged for agronomic review in demonstration queue. Recommended initial biological foliar application noted.',
        ]);

        return redirect()->route('advisory.show', $advisory->ticket_number)
            ->with('success', "Ticket #{$advisory->ticket_number} has been escalated to {$assigned}. Demonstration status updated.");
    }

    /**
     * Display advisory history for farmer.
     */
    public function history()
    {
        $user = Auth::user() ?? abort(401, 'Authentication required.');

        if ($user->isAdmin()) {
            Log::info('audit.advisory.admin_history', ['admin_id' => $user->id]);
            $advisories = Advisory::orderBy('created_at', 'desc')->paginate(12);
        } else {
            $advisories = Advisory::where('farmer_phone', $user->phone)
                ->orderBy('created_at', 'desc')
                ->paginate(12);
        }

        return view('pages.advisory-history', compact('advisories'));
    }
}
