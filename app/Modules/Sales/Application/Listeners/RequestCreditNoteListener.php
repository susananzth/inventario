<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Listeners;

use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;

/** Una devolución de una venta con comprobante genera su nota de crédito. */
final readonly class RequestCreditNoteListener
{
    public function __construct(private FiscalDocumentIssuer $issuer) {}

    public function handle(SaleReturned $event): void
    {
        $this->issuer->issueCreditNoteForReturn($event->saleReturn->id);
    }
}
