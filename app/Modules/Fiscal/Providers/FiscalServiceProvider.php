<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Providers;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\Services\FiscalDocumentService;
use App\Modules\Fiscal\Infrastructure\Gateways\GreenterGateway;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;
use Illuminate\Support\ServiceProvider;

final class FiscalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FiscalDocumentIssuer::class, FiscalDocumentService::class);
        // Proveedor por empresa (OSE/PSE) en la Fase 14b; hoy solo SUNAT directo.
        $this->app->bind(FiscalGateway::class, GreenterGateway::class);
    }
}
