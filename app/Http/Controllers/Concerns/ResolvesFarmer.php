<?php

namespace App\Http\Controllers\Concerns;

use App\Models\FarmerProfile;
use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Support\Facades\Auth;

trait ResolvesFarmer
{
    /**
     * The signed-in farmer (or admin); the demo farmer only when demo mode is on.
     */
    protected function getActiveFarmer(): User
    {
        $user = Auth::user();
        if (! $user) {
            return $this->demoFarmer();
        }

        abort_if(! $user->isFarmer() && ! $user->isAdmin(), 403, 'Farmer account required.');

        return $user;
    }

    protected function demoFarmer(): User
    {
        abort_unless(DemoMode::enabled(), 401, 'Authentication required.');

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
     * The farmer's profile, created from what the account already says. Details the farmer has not given stay empty.
     */
    protected function farmerProfile(User $user): FarmerProfile
    {
        return $user->farmerProfile ?? FarmerProfile::firstOrCreate(['user_id' => $user->id], [
            'farm_name' => "{$user->name}'s Farm",
            'district' => $user->district,
            'state' => $user->state ?? 'Gujarat',
            'pincode' => $user->pincode,
        ])->refresh();
    }
}
