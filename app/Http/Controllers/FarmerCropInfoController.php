<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\CropGuide;
use App\Models\CropVideo;
use App\Models\MandiPrice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmerCropInfoController extends Controller
{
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
     * Display the personalized Crop Info Knowledge Hub.
     */
    public function index(Request $request): View
    {
        $user = $this->getFarmerUser();
        $profile = $user->farmerProfile;
        $myCropSlugs = $profile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        // Determine requested crop
        $activeSlug = $request->query('crop');
        if (! $activeSlug || ! Crop::where('slug', $activeSlug)->exists()) {
            $activeSlug = $myCropSlugs[0] ?? 'cotton';
        }

        $activeCrop = Crop::where('slug', $activeSlug)->firstOrFail();

        // 1. My crops list for the top navigation bar
        $myCrops = Crop::whereIn('slug', $myCropSlugs)
            ->where('is_active', true)
            ->get();

        if ($myCrops->isEmpty()) {
            $myCrops = Crop::where('slug', $activeSlug)->get();
        }

        // 2. Multilingual Agronomic Guide for Active Crop
        $guide = CropGuide::where('crop_slug', $activeSlug)->first();

        // 3. Educational Expert Videos
        $videos = CropVideo::where('crop_slug', $activeSlug)->get();
        if ($videos->isEmpty()) {
            $videos = CropVideo::take(3)->get();
        }

        // 4. Mandi Prices for this crop (respect production provider availability)
        $allMandiPrices = app(\App\Services\Mandi\MandiPriceServiceInterface::class)->getLatestPrices();
        if (app()->isProduction() && $allMandiPrices->isEmpty()) {
            $mandiPrices = collect();
        } else {
            $mandiPrices = MandiPrice::where('crop_slug', $activeSlug)
                ->orderBy('modal_price', 'desc')
                ->get();

            if ($mandiPrices->isEmpty() && ($activeSlug === 'wheat' || $activeSlug === 'grain')) {
                $mandiPrices = MandiPrice::whereIn('crop_slug', ['wheat', 'grain'])->get();
            }
        }

        // 5. Recommended Agricultural Inputs for this crop
        $relatedProducts = Product::where('is_active', true)
            ->whereJsonContains('target_crops', $activeSlug)
            ->take(6)
            ->get();

        if ($relatedProducts->isEmpty()) {
            $relatedProducts = Product::where('is_active', true)->take(4)->get();
        }

        // 6. Other available crops catalogue
        $allOtherCrops = Crop::where('is_active', true)
            ->whereNotIn('slug', ['grain', 'rice'])
            ->whereNotIn('slug', $myCropSlugs)
            ->orderBy('en_name')
            ->get();

        return view('farmer.crop-info', compact(
            'user',
            'myCrops',
            'activeCrop',
            'guide',
            'videos',
            'mandiPrices',
            'relatedProducts',
            'allOtherCrops'
        ));
    }
}
