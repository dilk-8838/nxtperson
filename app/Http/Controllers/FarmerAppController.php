<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\Crop;
use App\Models\Distributor;
use App\Models\FarmerProfile;
use App\Models\MandiPrice;
use App\Models\ProduceLot;
use App\Models\Product;
use App\Models\User;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmerAppController extends Controller
{
    public function __construct(
        protected WeatherServiceInterface $weatherService
    ) {}

    /**
     * Resolve active farmer user with demo fallback.
     */
    protected function getFarmerUser(): User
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
     * Display the mobile-first Farmer App Home Dashboard.
     */
    public function home(Request $request): View
    {
        $user = $this->getFarmerUser();
        $district = $user->district ?? 'Rajkot';

        // 1. Farmer Profile & Crop Preferences
        $profile = $user->farmerProfile;
        if (! $profile) {
            $profile = FarmerProfile::create([
                'user_id' => $user->id,
                'farm_name' => "{$user->name}'s Farm",
                'village' => 'Gondal',
                'taluka' => 'Gondal',
                'district' => $district,
                'state' => $user->state ?? 'Gujarat',
                'pincode' => $user->pincode ?? '360311',
                'total_acreage' => 12.5,
                'cultivated_acreage' => 12.5,
                'soil_type' => 'Deep Medium Black Cotton Soil',
                'irrigation_type' => 'drip',
                'crops_cultivated' => ['cotton', 'chilli', 'groundnut'],
                'expected_harvest_date' => now()->addDays(35)->toDateString(),
                'estimated_harvest_quantity' => 140,
                'estimated_harvest_unit' => 'Quintal',
                'verification_status' => 'verified',
            ]);
        }

        $cultivatedCrops = $profile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        // 2. Fetch Selected Crop Models for the horizontal chip bar
        $myCrops = Crop::whereIn('slug', $cultivatedCrops)
            ->where('is_active', true)
            ->get();

        if ($myCrops->isEmpty()) {
            $myCrops = Crop::whereIn('slug', ['cotton', 'chilli', 'groundnut'])->get();
        }

        // 3. APMC Mandi Rates for Farmer's Selected Crops (respect production provider availability)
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

        // 4. Local Agro-Weather Telemetry
        $weather = $this->weatherService->getZoneWeather($district);

        // 5. Active Produce Lots
        $lots = ProduceLot::with(['crop', 'primaryImage', 'latestAssessment'])
            ->where('farmer_id', $user->id)
            ->orderBy('id', 'desc')
            ->take(4)
            ->get();

        // 6. Recent Krishi Charcha Community Discussions
        $recentDiscussions = CommunityPost::with(['user', 'crop', 'comments'])
            ->where('status', 'published')
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        // 7. Recommended Agricultural Products matching farmer's crops
        $recommendedProducts = Product::where('is_active', true)
            ->where(function ($query) use ($cultivatedCrops) {
                foreach ($cultivatedCrops as $cropSlug) {
                    $query->orWhereJsonContains('target_crops', $cropSlug);
                }
            })
            ->take(4)
            ->get();

        if ($recommendedProducts->isEmpty()) {
            $recommendedProducts = Product::where('is_active', true)->take(4)->get();
        }

        // 8. Nearby Agro Stores / Distributors
        $localStores = Distributor::where('is_active', true)
            ->where('district', $district)
            ->take(2)
            ->get();

        if ($localStores->isEmpty()) {
            $localStores = Distributor::where('is_active', true)->take(2)->get();
        }

        // 9. Enrolled Farm Plots
        $plots = [
            [
                'name' => 'Kharif Cotton Plot A',
                'crop' => 'Shankar-6 Cotton',
                'crop_slug' => 'cotton',
                'area' => '8.5 Acres',
                'village' => $profile->village ?? 'Gondal',
                'soil' => $profile->soil_type ?? 'Medium Black Cotton',
                'stage' => 'Boll Formation Stage',
                'health' => 'NDVI 0.76 (Good)',
                'icon' => 'crop',
            ],
            [
                'name' => 'Groundnut Demonstration Plot B',
                'crop' => 'GG-20 Groundnut',
                'crop_slug' => 'groundnut',
                'area' => '4.0 Acres',
                'village' => $profile->village ?? 'Gondal',
                'soil' => 'Medium Black Soil',
                'stage' => 'Pegging Stage',
                'health' => 'NDVI 0.81 (Vigorous)',
                'icon' => 'leaf',
            ],
        ];

        return view('farmer.home', compact(
            'user',
            'profile',
            'cultivatedCrops',
            'myCrops',
            'mandiPrices',
            'weather',
            'lots',
            'recentDiscussions',
            'recommendedProducts',
            'localStores',
            'plots'
        ));
    }
}
