<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

/**
 * Emisión de comprobantes electrónicos. Lo implementa Fiscal; lo usa Sales.
 */
interface FiscalDocumentIssuer
{
    /** La empresa activa emite comprobantes electrónicos. */
    public function isEnabled(): bool;

    /**
     * Numera el comprobante de la venta (dentro de la transacción en curso) y lo envía al confirmar.
     * No hace nada si la venta no pidió comprobante o la empresa no emite.
     */
    public function issueForSale(int $saleId): void;

    /**
     * Nota de crédito por una devolución, si la venta tiene comprobante. Se numera dentro de
     * la transacción de la devolución y se envía al confirmar.
     */
    public function issueCreditNoteForReturn(int $returnId): void;

    /** Reenvía el comprobante fallido o, si fue rechazado, emite uno nuevo con otro número. */
    public function retryForSale(int $saleId): void;
}
