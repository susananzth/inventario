<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Providers;

use App\Modules\Fiscal\Infrastructure\Providers\SunatProvider;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Fiscal\Application\Listeners\EmitFiscalDocumentListener;
use App\Shared\Application\Contracts\FiscalProviderInterface;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;

final class FiscalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // For MVP, we hardcode SunatProvider. 
        // In real advanced scenario, it checks setting 'fiscal_provider'
        $this->app->bind(FiscalProviderInterface::class, SunatProvider::class);
    }

    public function boot(): void
    {
        Event::listen(
            SaleCreated::class,
            EmitFiscalDocumentListener::class,
        );
    }
}
