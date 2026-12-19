<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Http\Controllers;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga el XML firmado o la constancia de recepción (CDR) de un comprobante. Si lo emitió
 * un OSE, redirige a su enlace. El comprobante se busca dentro de la empresa activa: el de otra
 * empresa da 404.
 */
final readonly class FiscalFileController
{
    public function __construct(private CompanySettingsProvider $company) {}

    /** Boleta o factura de una venta (desde el historial de ventas). */
    public function forSale(int $sale, string $file): Response
    {
        abort_unless(auth()->user()?->hasPermissionTo('sales.history.view'), 403);

        $document = FiscalDocument::query()->where('sale_id', $sale)
            ->whereIn('document_type', [DocumentType::Factura, DocumentType::Boleta])
            ->latest('id')->firstOrFail();

        return $this->download($document, $file);
    }

    /** Cualquier comprobante, notas incluidas (desde el listado de comprobantes). */
    public function forDocument(int $document, string $file): Response
    {
        abort_unless(auth()->user()?->hasPermissionTo('fiscal.documents.view'), 403);

        return $this->download(FiscalDocument::query()->findOrFail($document), $file);
    }

    private function download(FiscalDocument $document, string $file): Response
    {
        $name = $document->fileName((string) $this->company->current()->fiscalNumber);
        $content = $file === 'xml' ? $document->xml : ($document->cdr !== null ? base64_decode($document->cdr, true) : null);

        if (is_string($content) && $content !== '') {
            return $file === 'xml'
                ? response($content, 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => 'attachment; filename="'.$name.'.xml"'])
                : response($content, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="R-'.$name.'.zip"']);
        }

        $link = $document->links[$file] ?? null;
        abort_unless(is_string($link) && str_starts_with($link, 'https://'), 404);

        return redirect()->away($link);
    }
}
