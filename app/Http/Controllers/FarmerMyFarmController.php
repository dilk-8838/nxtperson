<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesFarmer;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Rating\ReputationCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FarmerMyFarmController extends Controller
{
    use ResolvesFarmer;

    /**
     * Display My Farm and farmer profile hub.
     */
    public function index(): View
    {
        $user = $this->getActiveFarmer();
        $profile = $this->farmerProfile($user);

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
        $user = $this->getActiveFarmer();
        $profile = $user->farmerProfile;

        abort_unless($profile, 404, 'Farmer profile not found.');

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
