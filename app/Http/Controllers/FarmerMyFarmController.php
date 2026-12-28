<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\FarmerProfile;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Rating\ReputationCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmerMyFarmController extends Controller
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
     * Display My Farm and farmer profile hub.
     */
    public function index(): View
    {
        $user = $this->getFarmerUser();
        $district = $user->district ?? 'Rajkot';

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
        $crops = Crop::whereIn('slug', $cultivatedCrops)->get();

        // 1. Farmer Produce Lots
        $lots = ProduceLot::with(['crop', 'primaryImage', 'latestAssessment'])
            ->where('farmer_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();

        // 2. Reservations made by institutional buyers
        $lotIds = $lots->pluck('id');
        $reservations = ProduceReservation::with(['buyer', 'lot.crop'])
            ->whereIn('produce_lot_id', $lotIds)
            ->orderBy('id', 'desc')
            ->get();

        // 3. Purchase orders for agricultural inputs
        $inputOrders = PurchaseOrder::where('buyer_id', $user->id)
            ->where('item_type', 'input_product')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        // 4. Verified Farmer Reputation & Commercial Feedback
        $reputationService = app(ReputationCalculationService::class);
        $farmerReputation = $reputationService->getReputation(User::class, $user->id);

        return view('farmer.my-farm', compact(
            'user',
            'profile',
            'crops',
            'lots',
            'reservations',
            'inputOrders',
            'farmerReputation'
        ));
    }

    /**
     * Update farm profile details.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->getFarmerUser();
        $profile = $user->farmerProfile;

        if (! $profile) {
            abort(404, 'Farmer profile not found.');
        }

        $this->authorize('update', $profile);

        $validated = $request->validate([
            'farm_name' => 'required|string|max:100',
            'village' => 'required|string|max:100',
            'taluka' => 'required|string|max:100',
            'district' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'total_acreage' => 'required|numeric|min:0.5',
            'cultivated_acreage' => 'required|numeric|min:0.5',
            'soil_type' => 'nullable|string|max:100',
            'irrigation_type' => 'required|string|in:drip,sprinkler,flood,rainfed',
        ]);

        $profile->update($validated);

        return back()->with('success', 'Farm profile information updated successfully!');
    }
}
