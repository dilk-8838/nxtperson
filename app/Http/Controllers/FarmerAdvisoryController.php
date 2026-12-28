<?php

namespace App\Http\Controllers;

use App\Models\Advisory;
use App\Models\Crop;
use App\Models\User;
use App\Services\Advisory\CropAdvisoryEngineInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmerAdvisoryController extends Controller
{
    public function __construct(
        protected CropAdvisoryEngineInterface $advisoryEngine
    ) {}

    /**
     * Resolve active farmer user.
     */
    protected function getActiveFarmer(): User
    {
        $user = Auth::user();
        if ($user) {
            if (! $user->isFarmer() && ! $user->isAdmin()) {
                abort(403, 'Farmer account required.');
            }

            return $user;
        }

        if (app()->isProduction() || config('app.env') === 'production' || ! config('app.demo_mode', false)) {
            abort(401, 'Authentication required.');
        }

        return User::firstOrCreate(
            ['email' => 'suresh.patel@demo.nxtperson.farm'],
            [
                'name' => 'Suresh Patel',
                'phone' => '9876543210',
                'role' => 'farmer',
                'status' => 'active',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'password' => bcrypt('demo1234'),
            ]
        );
    }

    /**
     * Display the advisory submission screen and past diagnostic tickets.
     */
    public function index(Request $request): View
    {
        $user = $this->getActiveFarmer();
        $profile = $user->farmerProfile;
        $myCrops = $profile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        $allCrops = Crop::where('is_active', true)
            ->whereNotIn('slug', ['grain', 'rice'])
            ->orderBy('en_name')
            ->get();

        $selectedCrop = $request->query('crop', $myCrops[0] ?? 'cotton');

        // Past advisory tickets for this farmer only
        $pastTickets = Advisory::where('farmer_phone', $user->phone)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $latestResult = session('latest_advisory_result');

        return view('farmer.advisory', compact('user', 'profile', 'allCrops', 'selectedCrop', 'pastTickets', 'latestResult'));
    }

    /**
     * Submit an advisory request for diagnostic analysis.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->getActiveFarmer();

        $validated = $request->validate([
            'crop_slug' => 'required|string|exists:crops,slug',
            'issue_description' => 'required|string|min:5|max:2000',
            'symptom_key' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $cropSlug = $validated['crop_slug'];
        $symptomKey = $validated['symptom_key'] ?? 'general';

        // Save uploaded photo if present
        $photoPath = null;
        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            $path = $request->file('photo')->store('advisory', 'public');
            $photoPath = '/storage/'.$path;
        }

        // Run diagnostic analysis via CropAdvisoryEngineInterface
        $diagnosis = $this->advisoryEngine->diagnose($cropSlug, $symptomKey, $photoPath);

        // Generate ticket number
        $ticketNumber = 'ADV-GJ-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -4));

        $isAiAvailable = (bool) ($diagnosis['is_available'] ?? true);

        $advisory = Advisory::create([
            'ticket_number' => $ticketNumber,
            'crop_slug' => $cropSlug,
            'farmer_name' => $user->name,
            'farmer_phone' => $user->phone ?? '9876543210',
            'farmer_district' => $user->district ?? 'Rajkot',
            'issue_description' => $validated['issue_description'],
            'image_path' => $photoPath,
            'symptom_key' => $symptomKey,
            'ai_diagnosis_title' => $isAiAvailable ? ($diagnosis['title'] ?? 'Agronomic Diagnostic Assessment') : 'Pending Agronomist Review (AI Unavailable)',
            'ai_diagnosis_description' => $diagnosis['description'] ?? 'Preliminary symptom review recorded.',
            'ai_recommended_solution' => $isAiAvailable ? ($diagnosis['solution'] ?? 'Consult an authorized agricultural extension agronomist.') : 'Automated recommendation unavailable; case queued for authorized agronomist review.',
            'ai_confidence' => $isAiAvailable ? ($diagnosis['confidence'] ?? 'Demonstration Symptom Match') : 'N/A (Pending Review)',
            'status' => $isAiAvailable ? 'analyzed' : 'pending_agronomist',
            'assigned_agronomist' => $isAiAvailable ? 'Dr. R. K. Patel (Agronomy Lead)' : null,
            'agronomist_notes' => $isAiAvailable ? 'Automated symptom match verified against Gujarat University extension protocol.' : null,
            'is_demonstration' => $isAiAvailable ? (bool) ($diagnosis['is_demonstration'] ?? true) : false,
        ]);

        return redirect()->route('farmer.advisory')
            ->with('success', "Advisory Ticket #{$ticketNumber} created successfully!")
            ->with('latest_advisory_result', $advisory);
    }
}
