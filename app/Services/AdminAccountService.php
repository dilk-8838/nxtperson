<?php

namespace App\Services;

use App\Http\Controllers\PasswordResetController;
use App\Models\AdminActionLog;
use App\Models\User;
use App\Support\Reject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Adds and removes administrators. New ones choose their own password through a setup link, so nobody else knows it.
 */
class AdminAccountService
{
    /**
     * Give someone an admin level from the server. An existing administrator is changed; a new one waits for the setup link.
     *
     * @param  array{name: ?string, email: string, phone: ?string}  $details
     */
    public function appoint(array $details, string $level): User
    {
        return DB::transaction(function () use ($details, $level): User {
            $admin = User::where('email', $details['email'])->first() ?? $this->newAdmin($details);
            Reject::if(! $admin->isAdmin(), 'email', 'This email belongs to a user who is not an administrator. Use another email.');
            Reject::if($admin->isSuspended(), 'email', 'This administrator is suspended.');
            Reject::if($level !== User::ADMIN_MAIN && $admin->isMainAdmin(), 'email', 'This is the main admin. Use another email.');

            if ($level === User::ADMIN_MAIN) {
                User::where('admin_level', User::ADMIN_MAIN)->whereKeyNot($admin->id)->update(['admin_level' => null]);
            }
            $admin->forceFill(['admin_level' => $level])->save();
            AdminActionLog::record($admin, 'admin_appointed', $admin, "{$admin->name} became the {$level} admin (set on the server).");

            return $admin;
        });
    }

    /**
     * @param  array{name: string, email: string, phone: string}  $details
     */
    public function add(User $mainAdmin, array $details, bool $technical): User
    {
        return DB::transaction(function () use ($mainAdmin, $details, $technical): User {
            $admin = $this->newAdmin($details);
            $admin->forceFill(['admin_level' => $technical ? User::ADMIN_TECHNICAL : null])->save();
            AdminActionLog::record($mainAdmin, 'admin_added', $admin, 'Added '.($technical ? 'technical admin' : 'administrator')." {$admin->name} ({$admin->email}).");

            return $admin;
        });
    }

    public function suspend(User $actor, User $admin): void
    {
        Reject::if($admin->isMainAdmin(), 'admin', 'The main admin cannot be suspended.');

        DB::transaction(function () use ($actor, $admin): void {
            $admin->forceFill(['status' => 'suspended', 'remember_token' => null])->save();
            DB::table('password_reset_tokens')->where('email', $admin->email)->delete();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $admin->id)->delete();
            }
            AdminActionLog::record($actor, 'admin_suspended', $admin, "Suspended {$admin->name} ({$admin->email}).");
        });
    }

    /**
     * A setup link, valid for 24 hours and for one use. Also how a suspended administrator returns: with a new password.
     */
    public function setupLink(User $actor, User $admin, ?string $website = null): string
    {
        return DB::transaction(function () use ($actor, $admin, $website): string {
            if (! $admin->isAwaitingSetup()) {
                $admin->forceFill(['status' => 'pending', 'password' => Hash::make(Str::random(40))])->save();
            }
            AdminActionLog::record($actor, 'admin_setup_link', $admin, "Created a setup link for {$admin->name}.");

            $path = route('password.reset', ['token' => PasswordResetController::issueToken($admin), 'email' => $admin->email], false);

            return $website === null ? url($path) : rtrim($website, '/').$path;
        });
    }

    /**
     * @param  array{name: string, email: string, phone: string}  $details
     */
    private function newAdmin(array $details): User
    {
        return User::create($details + [
            'role' => 'admin',
            'status' => 'pending',
            'password' => Hash::make(Str::random(40)),
        ]);
    }
}
