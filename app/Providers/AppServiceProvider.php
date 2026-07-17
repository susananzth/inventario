<?php

namespace App\Providers;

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
        \Illuminate\Support\Facades\Event::listen(
            \App\Modules\Sales\Domain\Events\SaleCreated::class,
            \App\Modules\Inventory\Application\Listeners\DecrementStockFromSaleListener::class
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Modules\Sales\Domain\Events\SaleReturned::class,
            \App\Modules\Inventory\Application\Listeners\IncrementStockFromReturnListener::class
        );
    }
}
