<?php

namespace App\Http\Controllers;

use App\Models\LandParcel;
use App\Models\SoilTestRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class SoilTestRequestController extends Controller
{
    /**
     * Display the Know Your Soil service page with prominent "Book a Request" CTA and farmer tracking.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $farmer = $user && $user->role === 'farmer' ? $user : null;

        $parcels = $farmer
            ? LandParcel::where('farmer_id', $farmer->id)->get()
            : collect();

        $myRequests = $farmer
            ? SoilTestRequest::where('farmer_id', $farmer->id)
                ->where('phone', $farmer->phone)
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        $prefill = [
            'farm_name' => $request->query('farm', $farmer?->farmerProfile?->farm_name ?? ''),
            'district' => $request->query('district', $farmer?->district ?? ''),
            'area_acres' => $request->query('acres', $farmer?->farmerProfile?->total_acreage ?? ''),
        ];

        return view('pages.soil-testing', compact('farmer', 'parcels', 'myRequests', 'prefill'));
    }

    /**
     * Store a new soil testing request.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $isDemoAllowed = ! app()->isProduction() && config('app.env') !== 'production' && config('app.demo_mode', false);
        if (! $user && ! $isDemoAllowed) {
            return redirect()->route('login')->with('error', 'Please sign in to submit a soil testing request.');
        }

        $farmer = $user
            ? $user
            : User::where('role', 'farmer')->first();

        $validated = $request->validate([
            'farmer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'farm_name' => 'required|string|max:255',
            'district' => 'required|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'village' => 'nullable|string|max:100',
            'area_acres' => 'required|numeric|min:0.1|max:1000',
            'current_crop' => 'nullable|string|max:100',
            'testing_package' => 'required|string|in:standard_npk,comprehensive_micronutrient,soil_health_card,salinity_drainage',
            'preferred_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('private/soil_attachments', 'local');
        }

        $soilRequest = SoilTestRequest::create([
            'request_number' => SoilTestRequest::generateRequestNumber(),
            'farmer_id' => $farmer ? $farmer->id : (User::where('role', 'farmer')->value('id') ?? 1),
            'farmer_name' => $validated['farmer_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? $farmer?->email,
            'farm_name' => $validated['farm_name'],
            'district' => $validated['district'],
            'taluka' => $validated['taluka'] ?? null,
            'village' => $validated['village'] ?? null,
            'area_acres' => $validated['area_acres'],
            'current_crop' => $validated['current_crop'] ?? null,
            'testing_package' => $validated['testing_package'],
            'preferred_date' => $validated['preferred_date'],
            'notes' => $validated['notes'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => SoilTestRequest::STATUS_SUBMITTED,
        ]);

        $signedUrl = app(\App\Services\TrackingTokenService::class)->issueSignedUrl(
            'soil.show',
            ['soilTestRequest' => $soilRequest->id],
            (int) ($soilRequest->tracking_token_generation ?? 1),
            now()->addDays(30)
        );

        return redirect($signedUrl)
            ->with('tracking_url', $signedUrl)
            ->with('success', "Soil testing request #{$soilRequest->request_number} submitted successfully! Save this private signed tracking link.");
    }

    /**
     * Show tracking details of a specific soil test request.
     */
    public function show(Request $request, SoilTestRequest $soilTestRequest)
    {
        $hasValidToken = app(\App\Services\TrackingTokenService::class)->isValidRequest(
            $request,
            'soil',
            (string) $soilTestRequest->id,
            (int) ($soilTestRequest->tracking_token_generation ?? 1)
        );

        if (! $hasValidToken) {
            $user = Auth::user();
            if ($user && $user->isSuspended()) {
                abort(403, 'Your account is suspended.');
            }
            $isOwner = $user
                && (int) $user->id === (int) $soilTestRequest->farmer_id
                && $user->phone === $soilTestRequest->phone;
            $isScopedStaff = $user && $this->isAssignedOfficerOrOrgAdmin($user, $soilTestRequest->assigned_officer_id, $soilTestRequest->organization_type, $soilTestRequest->organization_id);
            $isAdmin = $user && $user->isAdmin();

            if (! $isOwner && ! $isScopedStaff && ! $isAdmin) {
                abort(403, 'A valid signed tracking token or authorized account is required to view this soil test request.');
            }

            if ($isAdmin) {
                Log::info('audit.soil.admin_view', [
                    'admin_id' => $user->id,
                    'soil_test_request_id' => $soilTestRequest->id,
                    'request_number' => $soilTestRequest->request_number,
                ]);
            }
        }

        return view('pages.soil-test-detail', [
            'soilTestRequest' => $soilTestRequest,
            'reportSignedUrl' => in_array($soilTestRequest->status, [SoilTestRequest::STATUS_REPORT_AVAILABLE, SoilTestRequest::STATUS_COMPLETED], true)
                ? app(\App\Services\TrackingTokenService::class)->issueSignedUrl(
                    'soil.report',
                    ['soilTestRequest' => $soilTestRequest->id],
                    (int) ($soilTestRequest->tracking_token_generation ?? 1),
                    now()->addDays(30)
                )
                : null,
        ]);
    }

    /**
     * Download Digital Soil Health Card report for an authorized request.
     */
    public function downloadReport(Request $request, SoilTestRequest $soilTestRequest)
    {
        $hasValidToken = app(\App\Services\TrackingTokenService::class)->isValidRequest(
            $request,
            'soil',
            (string) $soilTestRequest->id,
            (int) ($soilTestRequest->tracking_token_generation ?? 1)
        );

        if (! $hasValidToken) {
            $user = Auth::user();
            if ($user && $user->isSuspended()) {
                abort(403, 'Your account is suspended.');
            }
            $isOwner = $user
                && (int) $user->id === (int) $soilTestRequest->farmer_id
                && $user->phone === $soilTestRequest->phone;
            $isScopedStaff = $user && $this->isAssignedOfficerOrOrgAdmin($user, $soilTestRequest->assigned_officer_id, $soilTestRequest->organization_type, $soilTestRequest->organization_id);
            $isAdmin = $user && $user->isAdmin();

            if (! $isOwner && ! $isScopedStaff && ! $isAdmin) {
                abort(403, 'Unauthorized to download this soil health card.');
            }

            if ($isAdmin) {
                Log::info('audit.soil.admin_download', [
                    'admin_id' => $user->id,
                    'soil_test_request_id' => $soilTestRequest->id,
                    'request_number' => $soilTestRequest->request_number,
                ]);
            }
        }

        if (! in_array($soilTestRequest->status, [SoilTestRequest::STATUS_REPORT_AVAILABLE, SoilTestRequest::STATUS_COMPLETED], true)) {
            abort(404, 'Soil health card report is not yet available.');
        }

        $content = implode("\n", [
            'NxtPerson Agritech — Digital Soil Health Card',
            'Request Number: '.$soilTestRequest->request_number,
            'Farmer: '.$soilTestRequest->farmer_name,
            'Farm: '.$soilTestRequest->farm_name.' ('.$soilTestRequest->district.')',
            'Package: '.$soilTestRequest->testing_package,
            'Status: '.$soilTestRequest->status,
            'Generated At: '.now()->toIso8601String(),
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="soil-health-card-'.$soilTestRequest->request_number.'.txt"',
        ]);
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
     * Admin Index for Soil Test Requests.
     */
    public function adminIndex(Request $request)
    {
        $status = $request->query('status');
        $query = SoilTestRequest::with('farmer')->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $requests = $query->paginate(15);

        return view('pages.admin-soil-tests', compact('requests', 'status'));
    }

    /**
     * Admin update status of a soil test request.
     */
    public function adminUpdateStatus(Request $request, SoilTestRequest $soilTestRequest)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:submitted,under_review,scheduled,sample_collection,testing_in_progress,report_available,completed,cancelled',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $updates = [
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $soilTestRequest->admin_notes,
        ];

        if ($validated['status'] === SoilTestRequest::STATUS_SCHEDULED && ! $soilTestRequest->scheduled_at) {
            $updates['scheduled_at'] = now()->addDays(2);
        } elseif ($validated['status'] === SoilTestRequest::STATUS_SAMPLE_COLLECTION && ! $soilTestRequest->sample_collected_at) {
            $updates['sample_collected_at'] = now();
        } elseif ($validated['status'] === SoilTestRequest::STATUS_REPORT_AVAILABLE && ! $soilTestRequest->report_available_at) {
            $updates['report_available_at'] = now();
        }

        $soilTestRequest->update($updates);

        return redirect()->back()->with('success', "Request #{$soilTestRequest->request_number} status updated to ".ucfirst(str_replace('_', ' ', $validated['status'])));
    }
}
