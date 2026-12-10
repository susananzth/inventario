<?php

namespace App\Providers;

use App\Modules\Inventory\Application\Listeners\DecrementStockFromSaleListener;
use App\Modules\Inventory\Application\Listeners\IncrementStockFromReturnListener;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Sales\Domain\Events\SaleReturned;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(
            SaleCreated::class,
            DecrementStockFromSaleListener::class
        );
        Event::listen(
            SaleReturned::class,
            IncrementStockFromReturnListener::class
        );
    }
}
