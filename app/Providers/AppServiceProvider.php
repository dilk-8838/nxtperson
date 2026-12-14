<?php

namespace App\Providers;

use App\Events\ProduceInventoryPublished;
use App\Listeners\NotifyEligibleBuyers;
use App\Models\User;
use App\Services\Advisory\CropAdvisoryEngineInterface;
use App\Services\Advisory\SampleAiCropDiagnosticEngine;
use App\Services\Grading\ProduceGradingServiceInterface;
use App\Services\Grading\SampleProduceGradingProvider;
use App\Services\Mandi\GujaratApmcSeededProvider;
use App\Services\Mandi\MandiPriceServiceInterface;
use App\Services\Pricing\ProducePricingServiceInterface;
use App\Services\Pricing\SampleProducePricingProvider;
use App\Services\SqliteMigrationPreflightService;
use App\Services\Weather\GujaratSampleWeatherProvider;
use App\Services\Weather\WeatherServiceInterface;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Modular agricultural service bindings
        $this->app->singleton(WeatherServiceInterface::class, GujaratSampleWeatherProvider::class);
        $this->app->singleton(CropAdvisoryEngineInterface::class, SampleAiCropDiagnosticEngine::class);
        $this->app->singleton(MandiPriceServiceInterface::class, GujaratApmcSeededProvider::class);
        $this->app->singleton(ProduceGradingServiceInterface::class, SampleProduceGradingProvider::class);
        $this->app->singleton(ProducePricingServiceInterface::class, SampleProducePricingProvider::class);
        $this->app->singleton(SqliteMigrationPreflightService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
