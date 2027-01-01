<?php

namespace App\Http\Controllers\Concerns;

use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Support\Facades\Auth;

trait ResolvesSupplier
{
    /**
     * @return array{0: User, 1: SupplierOrganization}
     */
    protected function getSupplierContext(): array
    {
        $user = $this->getSupplierUser();

        return [$user, $this->getOrCreateSupplierOrg($user)];
    }

    /**
     * The signed-in supplier (or admin); the demo supplier only when demo mode is on.
     */
    protected function getSupplierUser(): User
    {
        $user = Auth::user();
        if ($user) {
            if (! $user->isSupplier() && ! $user->isAdmin()) {
                abort(403, 'Supplier account required.');
            }

            return $user;
        }

        abort_unless(DemoMode::enabled(), 401, 'Authentication required.');

        return User::firstOrCreate(
            ['email' => 'supplier.agritech@demo.nxtperson.farm'],
            [
                'name' => 'AgriTech Inputs Gujarat (Demo Supplier)',
                'phone' => '9876543220',
                'role' => 'supplier',
                'status' => 'active',
                'district' => 'Anand',
                'state' => 'Gujarat',
                'pincode' => '388001',
                'password' => bcrypt('demo1234'),
            ]
        );
    }

    protected function getOrCreateSupplierOrg(User $user): SupplierOrganization
    {
        $org = $user->primarySupplierOrganization();
        if ($org) {
            return $org;
        }

        abort_if(! DemoMode::enabled() || Auth::check(), 403, 'No active supplier organization membership.');

        return $this->demoSupplierOrganization($user);
    }

    protected function demoSupplierOrganization(User $user): SupplierOrganization
    {
        $org = SupplierOrganization::firstOrCreate(
            ['slug' => 'agritech-inputs-gujarat'],
            [
                'name' => 'AgriTech Inputs Gujarat Pvt Ltd',
                'category' => 'multi_category',
                'description' => 'Manufacturer and distributor of certified hybrid seeds, micronutrients, bio-fertilizers, and farm equipment.',
                'gst_number' => '24AAACA1234A1Z5',
                'license_number' => 'GUJ/AGRI/DIST/2026/889',
                'authorized_representative_name' => $user->name,
                'contact_email' => $user->email,
                'contact_phone' => $user->phone ?? '9876543220',
                'operating_address' => 'GIDC Industrial Estate, Phase 2, Anand',
                'district' => $user->district ?? 'Anand',
                'state' => 'Gujarat',
                'pincode' => $user->pincode ?? '388001',
                'verification_status' => SupplierOrganization::STATUS_APPROVED,
                'verified_at' => now(),
            ]
        );

        SupplierMember::firstOrCreate(
            ['supplier_organization_id' => $org->id, 'user_id' => $user->id],
            ['role_in_org' => 'owner', 'is_primary_contact' => true]
        );

        return $org;
    }
}
