<?php

namespace App\Providers;

use App\Application\Common\EventBus;
use App\Application\Inventari\InventoryService;
use App\Application\Inventari\InventoryServiceImpl;
use App\Application\Rishperndarja\RedistributionService;
use App\Domain\Rishperndarja\Matching\MatchingStrategyFactory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Moduli Rishpërndarja merr vetëm ndërfaqen, jo implementimin.
        $this->app->bind(InventoryService::class, InventoryServiceImpl::class);

        $this->app->singleton(EventBus::class);

        $this->app->singleton(MatchingStrategyFactory::class, fn () => new MatchingStrategyFactory(
            config('medishare.matching_strategy', 'nearest_expiry')
        ));
    }

    public function boot(): void
    {
        // Observer: Rishpërndarja dëgjon ngjarjet e Inventarit.
        $this->app->make(EventBus::class)->subscribe(
            EventBus::BATCH_NEAR_EXPIRY,
            fn (array $payload) => $this->app->make(RedistributionService::class)->onBatchNearExpiry($payload)
        );
    }
}
