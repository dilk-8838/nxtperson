<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SetUpAdminsCommand extends Command
{
    protected $signature = 'admin:setup';

    protected $description = 'Set the main admin and the technical admin, and print the links where they choose their passwords.';

    public function handle(AdminAccountService $accounts): int
    {
        $main = $this->appoint($accounts, User::ADMIN_MAIN, 'Email of the MAIN admin (runs the website)');
        if (! $main) {
            return self::FAILURE;
        }

        $technical = $this->appoint($accounts, User::ADMIN_TECHNICAL, 'Email of the TECHNICAL admin (repairs the website), or press Enter to skip');
        if ($technical === null) {
            return self::FAILURE;
        }

        $this->suspendOthers($accounts, $main);

        $waiting = array_filter([$main, $technical], fn (User|false $admin): bool => $admin && $admin->isAwaitingSetup());
        if ($waiting !== []) {
            $website = (string) $this->ask('Website address people open', config('app.url'));
            foreach ($waiting as $admin) {
                $this->newLine();
                $this->info("Link for {$admin->name}. Send it only to them. It works once, for 24 hours:");
                $this->line($accounts->setupLink($main, $admin, $website));
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return User|false|null The admin, false when skipped, null when refused.
     */
    private function appoint(AdminAccountService $accounts, string $level, string $question): User|false|null
    {
        $email = mb_strtolower(trim((string) $this->ask($question)));
        if ($email === '' && $level === User::ADMIN_TECHNICAL) {
            return false;
        }

        $existing = User::where('email', $email)->first();
        $details = ['name' => $existing?->name, 'email' => $email, 'phone' => $existing?->phone];
        if (! $existing) {
            $details['name'] = trim((string) $this->ask('Full name'));
            $details['phone'] = preg_replace('/[^0-9]/', '', (string) $this->ask('Mobile number (10 digits)'));
            $validator = Validator::make($details, User::adminRules());
            if ($validator->fails()) {
                $this->error(implode(' ', $validator->errors()->all()));

                return null;
            }
        }

        try {
            $admin = $accounts->appoint($details, $level);
        } catch (ValidationException $e) {
            $this->error($e->getMessage());

            return null;
        }
        $this->info("{$admin->name} is now the {$level} admin.");

        return $admin;
    }

    private function suspendOthers(AdminAccountService $accounts, User $main): void
    {
        $others = User::where('role', 'admin')->where('status', 'active')->whereNull('admin_level')->get();
        if ($others->isEmpty()) {
            return;
        }

        $this->warn('Other active administrators: '.$others->map(fn (User $u): string => "{$u->name} ({$u->email})")->implode(', '));
        $onlyTest = $others->every(fn (User $u): bool => str_ends_with((string) $u->email, '@demo.nxtperson.farm'));
        if ($this->confirm('Stop them from signing in?', $onlyTest)) {
            $others->each(fn (User $u) => $accounts->suspend($main, $u));
            $this->info('They can no longer sign in.');
        }
    }
}
