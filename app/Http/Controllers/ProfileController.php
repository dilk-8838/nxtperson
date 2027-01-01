<?php

namespace App\Http\Controllers;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\FpoOrganization;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Resolve the active authenticated user (with demo fallback for testing).
     */
    protected function getActiveUser(): User
    {
        $user = Auth::user();
        if ($user) {
            return $user;
        }

        if (! config('app.demo_mode', false) || app()->environment('production')) {
            abort(401, 'Authentication required.');
        }

        $demoRole = session('demo_role', 'farmer');

        return match ($demoRole) {
            'admin' => User::where('role', 'admin')->first() ?? User::first(),
            'supplier', 'distributor' => User::whereIn('role', ['supplier', 'distributor'])->first() ?? User::first(),
            'buyer' => User::where('role', 'buyer')->first() ?? User::first(),
            'fpo', 'cooperative' => User::whereIn('role', ['fpo', 'cooperative'])->first() ?? User::first(),
            default => User::where('role', 'farmer')->first() ?? User::first(),
        };
    }

    /**
     * Display user profile and account settings.
     */
    public function show(Request $request)
    {
        $user = $this->getActiveUser();
        $role = $user->role;

        $farmerProfile = $user->farmerProfile;
        $buyerProfile = $user->buyerProfile;
        $supplierOrg = $user->primarySupplierOrganization();
        $fpoOrg = $user->primaryFpoOrganization();

        // Verification metadata
        $verificationStatus = match ($role) {
            'farmer' => $farmerProfile?->verification_status ?? 'verified',
            'supplier', 'distributor' => $supplierOrg?->verification_status ?? 'pending',
            'buyer' => $buyerProfile?->verification_status ?? 'pending',
            'fpo', 'cooperative' => $fpoOrg?->verification_status ?? 'pending',
            'admin' => 'verified',
            default => 'verified',
        };

        $rejectionReason = match ($role) {
            'farmer' => $farmerProfile?->rejection_reason,
            'supplier', 'distributor' => $supplierOrg?->rejection_reason,
            'buyer' => $buyerProfile?->rejection_reason,
            'fpo', 'cooperative' => $fpoOrg?->rejection_reason,
            default => null,
        };

        $documentPath = match ($role) {
            'farmer' => $farmerProfile?->document_path,
            'supplier', 'distributor' => $supplierOrg?->document_path,
            'buyer' => $buyerProfile?->document_path,
            'fpo', 'cooperative' => $fpoOrg?->document_path,
            default => null,
        };

        return view('pages.profile', compact(
            'user',
            'role',
            'farmerProfile',
            'buyerProfile',
            'supplierOrg',
            'fpoOrg',
            'verificationStatus',
            'rejectionReason',
            'documentPath'
        ));
    }

    /**
     * Update personal and role-specific profile information.
     */
    public function update(Request $request)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'min:10', 'max:15', Rule::unique('users', 'phone')->ignore($user->id)],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],

            // Farmer fields
            'farm_name' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:100'],
            'total_acreage' => ['nullable', 'numeric', 'min:0'],
            'soil_type' => ['nullable', 'string', 'max:100'],
            'irrigation_type' => ['nullable', 'string', 'max:50'],
            'crops_cultivated' => ['nullable', 'array'],
            'expected_harvest_date' => ['nullable', 'date'],
            'estimated_harvest_quantity' => ['nullable', 'numeric', 'min:0'],
            'estimated_harvest_unit' => ['nullable', 'string', 'max:20'],

            // Supplier fields
            'business_name' => ['nullable', 'string', 'max:255'],
            'business_category' => ['nullable', 'string', 'max:50'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'operating_address' => ['nullable', 'string', 'max:500'],
            'business_description' => ['nullable', 'string', 'max:2000'],

            // Buyer fields
            'company_name' => ['nullable', 'string', 'max:255'],
            'buyer_type' => ['nullable', 'string', 'max:50'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'trade_license' => ['nullable', 'string', 'max:50'],
            'procurement_interests' => ['nullable', 'array'],

            // FPO fields
            'fpo_name' => ['nullable', 'string', 'max:255'],
            'organization_type' => ['nullable', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'incorporation_year' => ['nullable', 'integer', 'min:1950', 'max:'.date('Y')],
        ]);

        // 1. Update Core User Details
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => preg_replace('/[^0-9]/', '', $validated['phone']),
            'district' => $validated['district'],
            'state' => $validated['state'] ?? 'Gujarat',
            'pincode' => $validated['pincode'] ?? null,
        ]);

        $reverificationTriggered = false;

        // 2. Update Role Specific Information
        if ($user->isFarmer()) {
            $farmer = $user->farmerProfile ?? new FarmerProfile(['user_id' => $user->id]);
            $farmer->farm_name = $validated['farm_name'] ?? $farmer->farm_name ?? ($user->name."'s Farm");
            $farmer->village = $validated['village'] ?? $farmer->village;
            $farmer->district = $user->district;
            $farmer->state = $user->state;
            $farmer->pincode = $user->pincode;
            $farmer->total_acreage = $validated['total_acreage'] ?? $farmer->total_acreage ?? 0;
            $farmer->soil_type = $validated['soil_type'] ?? $farmer->soil_type;
            $farmer->irrigation_type = $validated['irrigation_type'] ?? $farmer->irrigation_type;
            if (isset($validated['crops_cultivated'])) {
                $farmer->crops_cultivated = $validated['crops_cultivated'];
            }
            if (! empty($validated['expected_harvest_date'])) {
                $farmer->expected_harvest_date = $validated['expected_harvest_date'];
            }
            if (isset($validated['estimated_harvest_quantity'])) {
                $farmer->estimated_harvest_quantity = $validated['estimated_harvest_quantity'];
                $farmer->estimated_harvest_unit = $validated['estimated_harvest_unit'] ?? 'Quintal';
            }
            $farmer->save();
        } elseif ($user->isSupplier()) {
            $org = $user->primarySupplierOrganization();
            if ($org) {
                $identityChanged = (isset($validated['business_name']) && $validated['business_name'] !== $org->name)
                    || (isset($validated['gst_number']) && $validated['gst_number'] !== $org->gst_number)
                    || (isset($validated['license_number']) && $validated['license_number'] !== $org->license_number);

                $orgData = [
                    'name' => $validated['business_name'] ?? $org->name,
                    'category' => $validated['business_category'] ?? $org->category,
                    'gst_number' => $validated['gst_number'] ?? $org->gst_number,
                    'license_number' => $validated['license_number'] ?? $org->license_number,
                    'operating_address' => $validated['operating_address'] ?? $org->operating_address,
                    'description' => $validated['business_description'] ?? $org->description,
                    'district' => $user->district,
                    'state' => $user->state,
                    'pincode' => $user->pincode,
                ];

                if ($identityChanged) {
                    $orgData['verification_status'] = SupplierOrganization::STATUS_PENDING;
                    $orgData['verified_at'] = null;
                    $orgData['verified_by'] = null;
                    $reverificationTriggered = true;
                }

                $org->update($orgData);
            }
        } elseif ($user->isBuyer()) {
            $buyer = $user->buyerProfile ?? new BuyerProfile(['user_id' => $user->id]);
            $identityChanged = $buyer->exists && (
                (isset($validated['company_name']) && $validated['company_name'] !== $buyer->company_name)
                || (isset($validated['gst_number']) && $validated['gst_number'] !== $buyer->gst_number)
                || (isset($validated['pan_number']) && $validated['pan_number'] !== $buyer->pan_number)
                || (isset($validated['trade_license']) && $validated['trade_license'] !== $buyer->trade_license)
            );

            $buyer->company_name = $validated['company_name'] ?? $buyer->company_name ?? ($user->name.' Procurement');
            $buyer->buyer_type = $validated['buyer_type'] ?? $buyer->buyer_type ?? 'processor';
            $buyer->gst_number = $validated['gst_number'] ?? $buyer->gst_number;
            $buyer->pan_number = $validated['pan_number'] ?? $buyer->pan_number;
            $buyer->trade_license = $validated['trade_license'] ?? $buyer->trade_license;
            $buyer->operating_address = $validated['operating_address'] ?? $buyer->operating_address;
            if (isset($validated['procurement_interests'])) {
                $buyer->procurement_interests = $validated['procurement_interests'];
            }
            $buyer->district = $user->district;
            $buyer->state = $user->state;
            $buyer->pincode = $user->pincode;

            if ($identityChanged) {
                $buyer->verification_status = BuyerProfile::STATUS_PENDING;
                $buyer->verified_at = null;
                $buyer->verified_by = null;
                $reverificationTriggered = true;
            }

            $buyer->save();
        } elseif ($user->isFpo()) {
            $fpo = $user->primaryFpoOrganization();
            if ($fpo) {
                $identityChanged = (isset($validated['fpo_name']) && $validated['fpo_name'] !== $fpo->name)
                    || (isset($validated['registration_number']) && $validated['registration_number'] !== $fpo->registration_number);

                $fpoData = [
                    'name' => $validated['fpo_name'] ?? $fpo->name,
                    'organization_type' => $validated['organization_type'] ?? $fpo->organization_type,
                    'registration_number' => $validated['registration_number'] ?? $fpo->registration_number,
                    'incorporation_year' => $validated['incorporation_year'] ?? $fpo->incorporation_year,
                    'registered_address' => $validated['operating_address'] ?? $fpo->registered_address,
                    'description' => $validated['business_description'] ?? $fpo->description,
                    'district' => $user->district,
                    'state' => $user->state,
                    'pincode' => $user->pincode,
                ];

                if ($identityChanged) {
                    $fpoData['verification_status'] = FpoOrganization::STATUS_PENDING;
                    $fpoData['verified_at'] = null;
                    $fpoData['verified_by'] = null;
                    $reverificationTriggered = true;
                }

                $fpo->update($fpoData);
            }
        }

        $message = $reverificationTriggered
            ? 'Profile updated. Because legal/business identity details changed, your account has been queued for re-verification.'
            : 'Profile and account details updated successfully.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Change account password.
     */
    public function updatePassword(Request $request)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return redirect()->back()->withErrors([
                'current_password' => 'The provided current password does not match our records.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => null,
        ])->save();

        if ($request->hasSession()) {
            $currentSessionId = $request->session()->getId();
            if (config('session.driver') === 'database') {
                \Illuminate\Support\Facades\DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            }
            $request->session()->regenerate();
            $request->session()->regenerateToken();
        }

        return redirect()->back()->with('success', 'Password updated successfully.');
    }

    /**
     * Resubmit verification document for review after rejection.
     */
    public function resubmitVerification(Request $request)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'verification_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('verification_document')->store('verification_documents', 'local');

        if ($user->isFarmer()) {
            $farmer = $user->farmerProfile;
            if ($farmer) {
                $farmer->update([
                    'document_path' => $path,
                    'verification_status' => 'pending',
                    'rejection_reason' => null,
                ]);
            }
        } elseif ($user->isSupplier()) {
            $org = $user->primarySupplierOrganization();
            if ($org) {
                $org->update([
                    'document_path' => $path,
                    'verification_status' => SupplierOrganization::STATUS_PENDING,
                    'rejection_reason' => null,
                ]);
            }
        } elseif ($user->isBuyer()) {
            $buyer = $user->buyerProfile;
            if ($buyer) {
                $buyer->update([
                    'document_path' => $path,
                    'verification_status' => BuyerProfile::STATUS_PENDING,
                    'rejection_reason' => null,
                ]);
            }
        } elseif ($user->isFpo()) {
            $fpo = $user->primaryFpoOrganization();
            if ($fpo) {
                $fpo->update([
                    'document_path' => $path,
                    'verification_status' => FpoOrganization::STATUS_PENDING,
                    'rejection_reason' => null,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Verification credentials re-submitted successfully. Your application has been moved to the administrative verification queue.');
    }
}
