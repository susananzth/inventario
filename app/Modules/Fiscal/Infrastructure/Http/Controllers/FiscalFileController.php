<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Http\Controllers;

use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga el XML firmado o la constancia de recepción (CDR) del comprobante de una venta.
 * El comprobante se busca dentro de la empresa activa: el de otra empresa da 404.
 */
final class FiscalFileController
{
    public function __invoke(int $sale, string $file, CompanySettingsProvider $company): Response
    {
        abort_unless(auth()->user()?->hasPermissionTo('sales.history.view'), 403);

        $document = FiscalDocument::query()->where('sale_id', $sale)->latest('id')->firstOrFail();
        $name = $document->fileName((string) $company->current()->fiscalNumber);

        if ($file === 'xml') {
            abort_if($document->xml === null, 404);

            return response($document->xml, 200, [
                'Content-Type' => 'application/xml',
                'Content-Disposition' => 'attachment; filename="'.$name.'.xml"',
            ]);
        }

        abort_if($document->cdr === null, 404);

        return response((string) base64_decode($document->cdr, true), 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="R-'.$name.'.zip"',
        ]);
    }
}
