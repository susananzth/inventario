<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

use App\Shared\Application\DTOs\FiscalReturnData;
use App\Shared\Application\DTOs\FiscalSaleData;

/**
 * Datos de ventas para el comprobante y el estado fiscal que se muestra en el historial.
 * Lo implementa Sales; lo usa Fiscal.
 */
interface FiscalSaleSource
{
    public function find(int $saleId): ?FiscalSaleData;

    public function findReturn(int $returnId): ?FiscalReturnData;

    /** Copia el estado del comprobante en la venta para listarla sin consultar Fiscal. */
    public function recordFiscalStatus(int $saleId, ?string $status, ?string $documentType, ?string $documentNumber, ?string $error): void;
}
