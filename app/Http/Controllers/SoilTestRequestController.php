<?php

namespace App\Http\Controllers;

use App\Models\LandParcel;
use App\Models\SoilTestRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SoilTestRequestController extends Controller
{
    /**
     * Display the Know Your Soil service page with prominent "Book a Request" CTA and farmer tracking.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Demo farmer fallback if not authenticated
        $farmer = $user && $user->role === 'farmer'
            ? $user
            : User::where('role', 'farmer')->first();

        // Enrolled land parcels of the farmer for dropdown
        $parcels = LandParcel::all();

        // Existing soil test requests of the farmer
        $myRequests = $farmer
            ? SoilTestRequest::where('farmer_id', $farmer->id)->orderBy('created_at', 'desc')->get()
            : collect();

        // Prefill from query if directed from Satellite Land Mapping
        $prefill = [
            'farm_name' => $request->query('farm', $farmer?->farmerProfile?->farm_name ?? ''),
            'district' => $request->query('district', $farmer?->district ?? 'Rajkot'),
            'area_acres' => $request->query('acres', $farmer?->farmerProfile?->total_acreage ?? '4.0'),
        ];

        return view('pages.soil-testing', compact('farmer', 'parcels', 'myRequests', 'prefill'));
    }

    /**
     * Store a new soil testing request.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $farmer = $user && $user->role === 'farmer'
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
            $attachmentPath = $request->file('attachment')->store('soil_attachments', 'public');
        }

        $soilRequest = SoilTestRequest::create([
            'request_number' => SoilTestRequest::generateRequestNumber(),
            'farmer_id' => $farmer ? $farmer->id : 1,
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

        return redirect()->route('soil.index')
            ->with('success', "Soil testing request #{$soilRequest->request_number} submitted successfully! Our agricultural field team will contact you to confirm the appointment.");
    }

    /**
     * Show tracking details of a specific soil test request.
     */
    public function show(SoilTestRequest $soilTestRequest)
    {
        return view('pages.soil-test-detail', compact('soilTestRequest'));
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
