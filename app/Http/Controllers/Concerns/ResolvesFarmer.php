<?php

namespace App\Http\Controllers\Concerns;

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

        if (! $user->isFarmer() && ! $user->isAdmin()) {
            abort(403, 'Farmer account required.');
        }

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
}
