<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesFarmer;
use App\Models\Advisory;
use App\Models\FarmerProfile;
use App\Models\LandParcel;
use App\Models\MandiPrice;
use App\Models\User;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Http\Request;

class FarmerDashboardController extends Controller
{
    use ResolvesFarmer;

    public function __construct(
        protected WeatherServiceInterface $weatherService
    ) {}

    /**
     * Display the comprehensive Farmer Portal dashboard.
     */
    public function index()
    {
        $user = $this->getActiveFarmer();
        $district = $user->district ?? 'Rajkot';

        // Persisted Farmer Profile
        $profile = $this->farmerProfile($user);

        // Linked FPO / Cooperative Affiliations
        $fpos = $user->associatedFpos()->get();

        // Farmer's Advisory Tickets (strictly scoped to this farmer)
        $advisories = Advisory::where('farmer_phone', $user->phone)
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        // Localized Gujarat Agro-Weather Telemetry
        $weather = $this->weatherService->getZoneWeather($district);

        // APMC Mandi Rates for farmer's cultivated crops (respect production provider availability)
        $cultivatedCrops = $profile->crops_cultivated ?? ['cotton', 'groundnut'];
        $allMandiPrices = app(\App\Services\Mandi\MandiPriceServiceInterface::class)->getLatestPrices();
        if (app()->isProduction() && $allMandiPrices->isEmpty()) {
            $mandiPrices = collect();
        } else {
            $mandiPrices = MandiPrice::whereIn('crop_slug', $cultivatedCrops)
                ->orderBy('modal_price', 'desc')
                ->take(6)
                ->get();

            if ($mandiPrices->isEmpty()) {
                $mandiPrices = MandiPrice::orderBy('modal_price', 'desc')->take(6)->get();
            }
        }

        $plots = LandParcel::where('farmer_id', $user->id)->orderBy('id')->get();

        return view('pages.farmer-dashboard', compact(
            'user',
            'profile',
            'district',
            'plots',
            'fpos',
            'advisories',
            'weather',
            'mandiPrices'
        ));
    }

    /**
     * Update farmer farm profile.
     */
    public function updateProfile(Request $request)
    {
        $user = $this->getActiveFarmer();
        $profile = $user->farmerProfile;

        if ($profile) {
            $this->authorize('update', $profile);
        }

        $validated = $request->validate([
            'farm_name' => 'required|string|max:255',
            'village' => 'nullable|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'district' => 'required|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'total_acreage' => 'required|numeric|min:0.1|max:1000',
            'cultivated_acreage' => 'nullable|numeric|min:0|max:1000',
            'soil_type' => 'nullable|string|max:100',
            'irrigation_type' => 'nullable|string|max:50',
            'crops_cultivated' => 'nullable|array',
            'crops_cultivated.*' => 'string|max:50',
            'expected_harvest_date' => 'nullable|date',
            'estimated_harvest_quantity' => 'nullable|numeric|min:0',
            'estimated_harvest_unit' => 'nullable|string|max:20',
            'kisan_credit_card' => 'nullable|string|max:50',
            'survey_number' => 'nullable|string|max:50',
        ]);

        if (! $profile) {
            $profile = new FarmerProfile(['user_id' => $user->id]);
        }

        $profile->fill($validated);
        $profile->save();

        // Also sync district/pincode to user
        $user->update([
            'district' => $validated['district'],
            'pincode' => $validated['pincode'] ?? $user->pincode,
        ]);

        return redirect()->back()->with('role_message', 'Farmer land and crop profile updated successfully.');
    }
}
