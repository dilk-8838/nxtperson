<?php

namespace App\Providers;

use App\Events\ProduceInventoryPublished;
use App\Listeners\NotifyEligibleBuyers;
use App\Models\User;
use App\Services\Advisory\CropAdvisoryEngineInterface;
use App\Services\Advisory\SampleAiCropDiagnosticEngine;
use App\Services\Advisory\UnavailableCropAdvisoryEngine;
use App\Services\Grading\ProduceGradingServiceInterface;
use App\Services\Grading\SampleProduceGradingProvider;
use App\Services\Grading\UnavailableProduceGradingProvider;
use App\Services\Mandi\GujaratApmcSeededProvider;
use App\Services\Mandi\MandiPriceServiceInterface;
use App\Services\Mandi\UnavailableMandiPriceProvider;
use App\Services\Pricing\ProducePricingServiceInterface;
use App\Services\Pricing\SampleProducePricingProvider;
use App\Services\Pricing\UnavailableProducePricingProvider;
use App\Services\SqliteMigrationPreflightService;
use App\Services\Weather\GujaratSampleWeatherProvider;
use App\Services\Weather\UnavailableWeatherProvider;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Modular agricultural service bindings (disable sample/seeded providers in production)
        $useSampleProviders = ! $this->app->isProduction();
        $this->app->singleton(WeatherServiceInterface::class, $useSampleProviders ? GujaratSampleWeatherProvider::class : UnavailableWeatherProvider::class);
        $this->app->singleton(CropAdvisoryEngineInterface::class, $useSampleProviders ? SampleAiCropDiagnosticEngine::class : UnavailableCropAdvisoryEngine::class);
        $this->app->singleton(MandiPriceServiceInterface::class, $useSampleProviders ? GujaratApmcSeededProvider::class : UnavailableMandiPriceProvider::class);
        $this->app->singleton(ProduceGradingServiceInterface::class, $useSampleProviders ? SampleProduceGradingProvider::class : UnavailableProduceGradingProvider::class);
        $this->app->singleton(ProducePricingServiceInterface::class, $useSampleProviders ? SampleProducePricingProvider::class : UnavailableProducePricingProvider::class);
        $this->app->singleton(SqliteMigrationPreflightService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($customHotFile = env('VITE_HOT_FILE')) {
            Vite::useHotFile((string) $customHotFile);
        }

        if (filter_var(env('APP_FORCE_HTTPS', false), FILTER_VALIDATE_BOOLEAN)) {
            URL::forceScheme('https');
        }

        Event::listen(
            ProduceInventoryPublished::class,
            NotifyEligibleBuyers::class,
        );

        Event::listen(MigrationsStarted::class, function (MigrationsStarted $event): void {
            app(SqliteMigrationPreflightService::class)->handleMigrationsStarted($event);
        });
        Event::listen(NoPendingMigrations::class, function (NoPendingMigrations $event): void {
            app(SqliteMigrationPreflightService::class)->handleNoPendingMigrations($event);
        });
        Event::listen(MigrationStarted::class, function (MigrationStarted $event): void {
            app(SqliteMigrationPreflightService::class)->handleMigrationStarted($event);
        });
        Event::listen(MigrationEnded::class, function (MigrationEnded $event): void {
            app(SqliteMigrationPreflightService::class)->handleMigrationEnded($event);
        });
        Event::listen(MigrationsEnded::class, function (MigrationsEnded $event): void {
            app(SqliteMigrationPreflightService::class)->handleMigrationsEnded($event);
        });

        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isSuspended()) {
                return false;
            }

            return null;
        });
    }
}
