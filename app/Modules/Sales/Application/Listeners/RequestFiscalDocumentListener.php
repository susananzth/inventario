<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Listeners;

use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;

/**
 * Pide el comprobante dentro de la transacción de la venta: si el cliente no es válido para
 * el comprobante pedido, la venta no se registra y el cajero ve el motivo.
 */
final readonly class RequestFiscalDocumentListener
{
    public function __construct(private FiscalDocumentIssuer $issuer) {}

    public function handle(SaleCreated $event): void
    {
        $this->issuer->issueForSale($event->sale->id);
    }
}
