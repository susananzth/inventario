<?php

namespace App\Providers;

use App\Modules\Catalog\Infrastructure\CatalogQuickProductCreator;
use App\Modules\Company\Infrastructure\EloquentCompanyRegistrar;
use App\Modules\Company\Infrastructure\EloquentCompanySettingsProvider;
use App\Modules\Currency\Infrastructure\EloquentExchangeRateProvider;
use App\Modules\Inventory\Application\Listeners\DecrementStockFromSaleListener;
use App\Modules\Inventory\Application\Listeners\IncrementStockFromReturnListener;
use App\Modules\Sales\Application\Listeners\RequestCreditNoteListener;
use App\Modules\Sales\Application\Listeners\RequestFiscalDocumentListener;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Modules\Sales\Infrastructure\EloquentFiscalSaleSource;
use App\Shared\Application\Contracts\CompanyRegistrar;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\Contracts\ExchangeRateProvider;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Application\Contracts\QuickProductCreator;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->bind(CompanyRegistrar::class, EloquentCompanyRegistrar::class);
        $this->app->bind(QuickProductCreator::class, CatalogQuickProductCreator::class);
        $this->app->bind(FiscalSaleSource::class, EloquentFiscalSaleSource::class);
        $this->app->bind(ExchangeRateProvider::class, EloquentExchangeRateProvider::class);

        $this->app->bind(
            CompanySettingsProvider::class,
            EloquentCompanySettingsProvider::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // La empresa activa es la del usuario autenticado (petición HTTP, Livewire o actingAs en pruebas).
        Event::listen(Authenticated::class, function (Authenticated $event): void {
            $companyId = $event->user->getAttribute('company_id');
            resolve(TenantContext::class)->set($companyId !== null ? (int) $companyId : null);
        });
        Event::listen(Logout::class, fn () => resolve(TenantContext::class)->forget());

        Event::listen(
            SaleCreated::class,
            DecrementStockFromSaleListener::class
        );
        Event::listen(
            SaleCreated::class,
            RequestFiscalDocumentListener::class
        );
        Event::listen(
            SaleReturned::class,
            IncrementStockFromReturnListener::class
        );
        Event::listen(
            SaleReturned::class,
            RequestCreditNoteListener::class
        );
    }
}
