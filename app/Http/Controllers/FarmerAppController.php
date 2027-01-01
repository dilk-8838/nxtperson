<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesFarmer;
use App\Models\CommunityPost;
use App\Models\Crop;
use App\Models\Distributor;
use App\Models\LandParcel;
use App\Models\MandiPrice;
use App\Models\ProduceLot;
use App\Models\Product;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FarmerAppController extends Controller
{
    use ResolvesFarmer;

    public function __construct(
        protected WeatherServiceInterface $weatherService
    ) {}

    /**
     * Display the mobile-first Farmer App Home Dashboard.
     */
    public function home(Request $request): View
    {
        $user = $this->getActiveFarmer();
        $district = $user->district ?? 'Rajkot';

        // 1. Farmer Profile & Crop Preferences
        $profile = $this->farmerProfile($user);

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
        $plots = LandParcel::where('farmer_id', $user->id)->orderBy('id')->get();

        return view('farmer.home', compact(
            'user',
            'profile',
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
