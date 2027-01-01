<?php

namespace App\Http\Controllers\Concerns;

use App\Models\FpoFarmerMembership;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Support\Facades\Auth;

trait ResolvesFpo
{
    /**
     * @return array{0: User, 1: FpoOrganization}
     */
    protected function getFpoContext(): array
    {
        $user = $this->getFpoUser();

        return [$user, $this->getOrCreateFpoOrg($user)];
    }

    /**
     * The signed-in FPO user (or admin); the demo FPO only when demo mode is on.
     */
    protected function getFpoUser(): User
    {
        $user = Auth::user();
        if ($user) {
            if (! $user->isFpo() && ! $user->isAdmin()) {
                abort(403, 'FPO account required.');
            }

            return $user;
        }

        abort_unless(DemoMode::enabled(), 401, 'Authentication required.');

        return User::firstOrCreate(
            ['email' => 'fpo.saurashtra@demo.nxtperson.farm'],
            [
                'name' => 'Saurashtra Kisan Producer Co. (Demo FPO)',
                'phone' => '9876543250',
                'role' => 'fpo',
                'status' => 'active',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360001',
                'password' => bcrypt('demo1234'),
            ]
        );
    }

    protected function getOrCreateFpoOrg(User $user): FpoOrganization
    {
        $org = $user->primaryFpoOrganization();
        if ($org) {
            return $org;
        }

        abort_if(! DemoMode::enabled() || Auth::check(), 403, 'No active FPO organization membership.');

        return $this->demoFpoOrganization($user);
    }

    protected function demoFpoOrganization(User $user): FpoOrganization
    {
        $org = FpoOrganization::firstOrCreate(
            ['slug' => 'saurashtra-kisan-producer-co'],
            [
                'name' => 'Saurashtra Kisan Producer Company Ltd',
                'organization_type' => 'Farmer Producer Company (FPC)',
                'registration_number' => 'U01100GJ2023PTC140221',
                'incorporation_year' => 2023,
                'description' => 'Farmer producer organization aggregating 450+ smallholder cotton, groundnut, and cumin growers across Rajkot and Gondal.',
                'registered_address' => 'Station Road, APMC Compound, Gondal',
                'village' => 'Gondal',
                'taluka' => 'Gondal',
                'district' => $user->district ?? 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'authorized_representative_name' => $user->name,
                'contact_email' => $user->email,
                'contact_phone' => $user->phone ?? '9876543250',
                'bank_name' => 'State Bank of India (Gondal Branch)',
                'bank_account_number' => '38992010992',
                'ifsc_code' => 'SBIN0000382',
                'verification_status' => FpoOrganization::STATUS_APPROVED,
                'verified_at' => now(),
            ]
        );

        FpoMember::firstOrCreate(
            ['fpo_organization_id' => $org->id, 'user_id' => $user->id],
            ['role_in_fpo' => 'admin', 'is_primary' => true]
        );

        // Link demo farmer as member
        $demoFarmer = User::where('email', 'suresh.patel@demo.nxtperson.farm')->first();
        if ($demoFarmer) {
            FpoFarmerMembership::firstOrCreate(
                ['fpo_organization_id' => $org->id, 'farmer_user_id' => $demoFarmer->id],
                [
                    'member_code' => 'SKPC-MEM-001',
                    'share_units' => 10,
                    'status' => 'active',
                    'joined_at' => now()->subMonths(6)->toDateString(),
                    'notes' => 'Founding member farmer (Gondal cluster).',
                ]
            );
        }

        return $org;
    }
}
