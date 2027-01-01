<?php

namespace App\Http\Controllers;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\FpoOrganization;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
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

        abort_if(! config('app.demo_mode', false) || app()->environment('production'), 401, 'Authentication required.');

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
            'farmer' => $farmerProfile?->verification_status ?? 'pending',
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

        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[^0-9]/', '', $request->input('phone'))]);
        }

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

        // 2. Update role-specific details; changing who the business legally is sends it back for verification
        $reverificationTriggered = match (true) {
            $user->isFarmer() => $this->updateDetails($user->farmerProfile ?? new FarmerProfile(['user_id' => $user->id, 'farm_name' => $user->name."'s Farm"]), $user, $validated, [
                'farm_name', 'village', 'total_acreage', 'soil_type', 'irrigation_type', 'crops_cultivated',
                'expected_harvest_date', 'estimated_harvest_quantity', 'estimated_harvest_unit',
            ]),
            $user->isSupplier() => $this->updateDetails($user->primarySupplierOrganization(), $user, $validated, [
                'business_name' => 'name', 'business_category' => 'category', 'gst_number', 'license_number',
                'operating_address', 'business_description' => 'description',
            ], ['name', 'gst_number', 'license_number']),
            $user->isBuyer() => $this->updateDetails($user->buyerProfile ?? new BuyerProfile(['user_id' => $user->id, 'company_name' => $user->name.' Procurement', 'buyer_type' => 'processor']), $user, $validated, [
                'company_name', 'buyer_type', 'gst_number', 'pan_number', 'trade_license', 'operating_address', 'procurement_interests',
            ], ['company_name', 'gst_number', 'pan_number', 'trade_license']),
            $user->isFpo() => $this->updateDetails($user->primaryFpoOrganization(), $user, $validated, [
                'fpo_name' => 'name', 'organization_type', 'registration_number', 'incorporation_year',
                'operating_address' => 'registered_address', 'business_description' => 'description',
            ], ['name', 'registration_number']),
            default => false,
        };

        $message = $reverificationTriggered
            ? 'Profile updated. Because legal/business identity details changed, your account has been queued for re-verification.'
            : 'Profile and account details updated successfully.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Save the submitted fields (blank ones keep their value) and report whether verification has to be repeated.
     *
     * @param  array<int|string, string>  $fields  input name => column, or just the name when they match
     * @param  list<string>  $identityColumns
     */
    private function updateDetails(?Model $record, User $user, array $validated, array $fields, array $identityColumns = []): bool
    {
        if (! $record) {
            return false;
        }

        $record->fill($user->only(['district', 'state', 'pincode']));
        foreach ($fields as $input => $column) {
            $value = $validated[is_int($input) ? $column : $input] ?? null;
            if ($value !== null) {
                $record->{$column} = $value;
            }
        }

        $identityChanged = $record->exists && $record->isDirty($identityColumns) && $identityColumns !== [];
        if ($identityChanged) {
            $record->verification_status = $record::STATUS_PENDING;
            $record->verified_at = null;
            $record->verified_by = null;
        }
        $record->save();

        return $identityChanged;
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

        $request->validate([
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
