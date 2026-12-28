<?php

namespace App\Services;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class TrackingTokenService
{
    public const EPOCH_KEY = 'tracking_token';

    public function currentEpoch(): int
    {
        $row = DB::table('system_security_epochs')
            ->where('epoch_key', self::EPOCH_KEY)
            ->first(['epoch_version']);

        return $row ? (int) $row->epoch_version : 1;
    }

    /**
     * Issue a temporary signed URL bound to the record's token generation and current security epoch.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function issueSignedUrl(
        string $routeName,
        array $parameters,
        int $generation,
        DateTimeInterface $expiration
    ): string {
        $parameters['gen'] = $generation;
        $parameters['epoch'] = $this->currentEpoch();

        return URL::temporarySignedRoute($routeName, $expiration, $parameters);
    }

    /**
     * Validate signature, generation, global restore/rotation epoch, and persistent revocation.
     */
    public function isValidRequest(
        Request $request,
        string $scope,
        string $resourceKey,
        int $currentGeneration
    ): bool {
        if (! $request->hasValidSignature()) {
            return false;
        }

        $queryGen = (int) $request->query('gen', 0);
        $queryEpoch = (int) $request->query('epoch', 0);

        if ($queryGen !== $currentGeneration || $queryEpoch !== $this->currentEpoch()) {
            return false;
        }

        if (Cache::has("revoked:{$scope}:{$resourceKey}:{$currentGeneration}") || Cache::has("revoked:{$scope}:{$resourceKey}")) {
            return false;
        }

        return ! DB::table('tracking_token_revocations')
            ->where('scope', $scope)
            ->where('resource_key', $resourceKey)
            ->where('token_generation', $currentGeneration)
            ->exists();
    }

    /**
     * Persistently revoke a tracking token generation in SQLite (append-only) and cache.
     */
    public function revoke(
        string $scope,
        string $resourceKey,
        int $generation,
        ?User $actor = null,
        ?string $reason = null
    ): void {
        DB::table('tracking_token_revocations')->insertOrIgnore([
            'scope' => $scope,
            'resource_key' => $resourceKey,
            'token_generation' => $generation,
            'reason' => $reason,
            'revoked_by' => $actor?->id,
            'revoked_at' => now(),
            'created_at' => now(),
        ]);

        Cache::put("revoked:{$scope}:{$resourceKey}:{$generation}", true, now()->addDays(30));
    }

    /**
     * Bump the global security epoch (e.g., after DB restore or key rotation) to fail-close older links.
     */
    public function rotateEpoch(?User $actor = null, ?string $reason = null): int
    {
        return DB::transaction(function () use ($actor, $reason): int {
            $nextEpoch = $this->currentEpoch() + 1;

            DB::table('system_security_epochs')->updateOrInsert(
                ['epoch_key' => self::EPOCH_KEY],
                [
                    'epoch_version' => $nextEpoch,
                    'reason' => $reason ?? 'Security epoch rotation',
                    'rotated_by' => $actor?->id,
                    'rotated_at' => now(),
                    'updated_at' => now(),
                ]
            );

            return $nextEpoch;
        });
    }
}
