<?php

namespace App\Support;

/**
 * Single source of truth for "may this request fall back to demonstration accounts?".
 * Never true in production, whatever the demo flag says.
 */
final class DemoMode
{
    public static function enabled(): bool
    {
        return ! app()->isProduction()
            && config('app.env') !== 'production'
            && (bool) config('app.demo_mode', false);
    }
}
