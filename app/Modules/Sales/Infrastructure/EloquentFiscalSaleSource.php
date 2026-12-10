<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure;

use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Application\DTOs\FiscalSaleLine;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final readonly class EloquentFiscalSaleSource implements FiscalSaleSource
{
    /** Unidad del catálogo → código de SUNAT (catálogo 03). Lo demás se vende por unidad. */
    private const array UNIT_CODES = [
        'KG' => 'KGM', 'KGS' => 'KGM', 'G' => 'GRM', 'GR' => 'GRM',
        'L' => 'LTR', 'LT' => 'LTR', 'LTS' => 'LTR', 'ML' => 'MLT',
        'M' => 'MTR', 'MT' => 'MTR', 'CM' => 'CMT',
    ];

    public function __construct(private CompanySettingsProvider $company) {}

    public function find(int $saleId): ?FiscalSaleData
    {
        /** @var Sale|null $sale */
        $sale = Sale::query()->find($saleId);

        if ($sale === null) {
            return null;
        }

        $dueDate = DB::table('accounts_receivables')->where('sale_id', $sale->id)->value('due_date');

        return new FiscalSaleData(
            saleId: $sale->id,
            companyId: (int) $sale->getAttribute('company_id'),
            branchId: (int) $sale->branch_id,
            issuedAt: DateTimeImmutable::createFromInterface($sale->created_at),
            currency: $sale->total->currency,
            receiptType: $sale->receipt_type,
            customerDocType: $sale->customer_doc_type ?? CustomerDocument::NONE,
            customerDocNumber: $sale->customer_doc_number ?? CustomerDocument::NONE,
            customerName: $sale->customer_name,
            customerAddress: $sale->customer_address,
            netAmount: $sale->subtotal->amount,
            taxAmount: $sale->tax_amount->amount,
            totalAmount: $sale->total->amount,
            taxRate: $this->company->current()->taxRate,
            onCredit: $sale->payment_condition === 'credito',
            dueDate: $dueDate !== null ? new DateTimeImmutable((string) $dueDate) : null,
            lines: $this->lines($sale->id),
        );
    }

    public function recordFiscalStatus(int $saleId, ?string $status, ?string $documentType, ?string $documentNumber, ?string $error): void
    {
        Sale::query()->whereKey($saleId)->update([
            'fiscal_status' => $status,
            'fiscal_document_type' => $documentType,
            'fiscal_document_number' => $documentNumber,
            'fiscal_errors' => $error !== null ? mb_substr($error, 0, 2000) : null,
        ]);
    }

    /** @return FiscalSaleLine[] */
    private function lines(int $saleId): array
    {
        // Tablas de Catalog y Promotions solo para leer nombres y unidades del comprobante.
        $rows = DB::table('sale_items')
            ->leftJoin('variants', 'variants.id', '=', 'sale_items.variant_id')
            ->leftJoin('products', 'products.id', '=', 'variants.product_id')
            ->leftJoin('units', 'units.id', '=', 'products.base_unit_id')
            ->leftJoin('combos', 'combos.id', '=', 'sale_items.combo_id')
            ->where('sale_items.sale_id', $saleId)
            ->orderBy('sale_items.id')
            ->get([
                'sale_items.id', 'sale_items.quantity', 'sale_items.subtotal_amount',
                'variants.sku', 'variants.attributes', 'products.name as product_name',
                'units.short_name as unit', 'combos.name as combo_name', 'combos.sku as combo_sku',
            ]);

        return $rows->map(fn (object $row) => new FiscalSaleLine(
            code: (string) ($row->sku ?? $row->combo_sku ?? $row->id),
            description: mb_substr($this->description($row), 0, 250),
            quantity: (float) $row->quantity,
            lineAmount: (int) $row->subtotal_amount,
            unitCode: self::UNIT_CODES[strtoupper((string) $row->unit)] ?? 'NIU',
        ))->all();
    }

    private function description(object $row): string
    {
        if ($row->combo_name !== null) {
            return (string) $row->combo_name;
        }

        $attributes = is_string($row->attributes) ? (array) json_decode($row->attributes, true) : [];
        $suffix = implode(' ', array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : null, $attributes)));

        return trim(($row->product_name ?? 'Producto').' '.$suffix);
    }
}
