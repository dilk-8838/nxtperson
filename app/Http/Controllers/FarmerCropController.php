<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\FarmerProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FarmerCropController extends Controller
{
    /**
     * Resolve the active farmer user and ensure profile exists.
     */
    protected function getFarmerProfile(): array
    {
        $user = Auth::user();
        if ($user) {
            if (! $user->isFarmer() && ! $user->isAdmin()) {
                abort(403, 'Farmer account required.');
            }
        } else {
            if (app()->isProduction() || config('app.env') === 'production' || ! config('app.demo_mode', false)) {
                abort(401, 'Authentication required.');
            }

            $user = User::firstOrCreate(
                ['email' => 'suresh.patel@demo.nxtperson.farm'],
                [
                    'name' => 'Suresh Patel (Demo Farmer)',
                    'phone' => '9876543210',
                    'role' => 'farmer',
                    'status' => 'active',
                    'district' => 'Rajkot',
                    'state' => 'Gujarat',
                    'pincode' => '360001',
                    'password' => bcrypt('demo1234'),
                ]
            );
        }

        $profile = $user->farmerProfile;
        if (! $profile) {
            $profile = FarmerProfile::create([
                'user_id' => $user->id,
                'farm_name' => "{$user->name}'s Farm",
                'village' => 'Gondal',
                'taluka' => 'Gondal',
                'district' => $user->district ?? 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'total_acreage' => 12.5,
                'cultivated_acreage' => 12.5,
                'soil_type' => 'Deep Medium Black Cotton Soil',
                'irrigation_type' => 'drip',
                'crops_cultivated' => ['cotton', 'chilli', 'groundnut'],
                'verification_status' => 'verified',
            ]);
        }

        return [$user, $profile];
    }

    /**
     * Display the visual multi-crop selection screen.
     */
    public function select(Request $request): View
    {
        [$user, $profile] = $this->getFarmerProfile();

        $allCrops = Crop::where('is_active', true)
            ->whereNotIn('slug', ['grain', 'rice']) // Use standardized 'wheat' and 'paddy'
            ->orderBy('en_name', 'asc')
            ->get();

        $selectedCrops = $profile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        return view('farmer.crops-select', compact('allCrops', 'selectedCrops', 'user', 'profile'));
    }

    /**
     * Save the updated crop preferences in the database.
     */
    public function update(Request $request): RedirectResponse
    {
        [$user, $profile] = $this->getFarmerProfile();

        $validated = $request->validate([
            'crops' => 'required|array|min:1',
            'crops.*' => 'required|string|exists:crops,slug',
        ], [
            'crops.required' => 'Please select at least one crop for your farm profile.',
            'crops.min' => 'Please select at least one crop for your farm profile.',
        ]);

        $selectedCrops = array_values(array_unique($validated['crops']));
        $profile->crops_cultivated = $selectedCrops;
        $profile->save();

        session(['farmer_selected_crops' => $selectedCrops]);

        return redirect()->route('farmer.dashboard')
            ->with('success', 'Your farm crop preferences have been successfully updated and saved!');
    }

    /**
     * Toggle a specific crop in farmer preferences.
     */
    public function toggle(Request $request, Crop $crop): JsonResponse|RedirectResponse
    {
        [$user, $profile] = $this->getFarmerProfile();

        $currentCrops = $profile->crops_cultivated ?? ['cotton', 'chilli'];
        $slug = $crop->slug;

        if (in_array($slug, $currentCrops, true)) {
            // Cannot remove the last remaining crop
            if (count($currentCrops) <= 1) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'You must keep at least one crop selected.',
                    ], 422);
                }

                return back()->with('warning', 'You must keep at least one crop selected.');
            }
            $currentCrops = array_values(array_diff($currentCrops, [$slug]));
            $action = 'removed';
        } else {
            $currentCrops[] = $slug;
            $action = 'added';
        }

        $profile->crops_cultivated = $currentCrops;
        $profile->save();

        session(['farmer_selected_crops' => $currentCrops]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'action' => $action,
                'selected_crops' => $currentCrops,
            ]);
        }

        return back()->with('success', "Crop {$crop->localized_name} has been {$action}!");
    }
}
