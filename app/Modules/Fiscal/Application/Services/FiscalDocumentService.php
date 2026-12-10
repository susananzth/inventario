<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

use App\Modules\Fiscal\Application\Jobs\SendFiscalDocumentJob;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Shared\Application\Contracts\FiscalDocumentIssuer;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final readonly class FiscalDocumentService implements FiscalDocumentIssuer
{
    public function __construct(
        private FiscalSaleSource $sales,
        private SeriesAllocator $allocator,
    ) {}

    public function isEnabled(): bool
    {
        return FiscalSetting::current()->enabled;
    }

    public function issueForSale(int $saleId): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $sale = $this->sales->find($saleId);
        if ($sale === null || $sale->receiptType === null) {
            return;
        }

        $current = $this->latestFor($saleId);
        if ($current !== null && $current->status !== FiscalStatus::Rejected) {
            return;
        }

        $type = $sale->receiptType === FiscalSaleData::RECEIPT_FACTURA ? DocumentType::Factura : DocumentType::Boleta;
        [$customer, $name] = $this->customer($sale, $type);

        DB::transaction(function () use ($sale, $type, $customer, $name): void {
            $number = $this->allocator->next($type, $sale->branchId);

            $document = FiscalDocument::create([
                'sale_id' => $sale->saleId,
                'document_type' => $type,
                'series' => $number['series'],
                'number' => $number['number'],
                'issued_at' => $sale->issuedAt,
                'currency' => $sale->currency,
                'total_amount' => $sale->totalAmount,
                'customer_doc_type' => $customer->type,
                'customer_doc_number' => $customer->number,
                'customer_name' => $name,
                'status' => FiscalStatus::Pending,
            ]);

            $this->sales->recordFiscalStatus($sale->saleId, FiscalStatus::Pending->value, $type->value, $document->fullNumber(), null);

            dispatch(new SendFiscalDocumentJob($document->id, $sale->companyId))->afterCommit();
        });
    }

    public function retryForSale(int $saleId): void
    {
        $document = $this->latestFor($saleId);

        if ($document === null || $document->status === FiscalStatus::Rejected) {
            $this->issueForSale($saleId);

            return;
        }

        if ($document->status !== FiscalStatus::Failed) {
            return;
        }

        $document->update(['status' => FiscalStatus::Pending]);
        $this->sales->recordFiscalStatus($saleId, FiscalStatus::Pending->value, $document->document_type->value, $document->fullNumber(), null);
        dispatch(new SendFiscalDocumentJob($document->id, $document->company_id));
    }

    private function latestFor(int $saleId): ?FiscalDocument
    {
        return FiscalDocument::query()->where('sale_id', $saleId)->latest('id')->first();
    }

    /**
     * Factura: RUC y razón social obligatorios. Boleta: el documento es opcional salvo desde el
     * monto que fija SUNAT (S/ 700).
     *
     * @return array{0: CustomerDocument, 1: string}
     *
     * @throws ValidationException
     */
    private function customer(FiscalSaleData $sale, DocumentType $type): array
    {
        try {
            $document = CustomerDocument::of($sale->customerDocType, $sale->customerDocNumber);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['customer' => $e->getMessage()]);
        }

        $name = trim((string) $sale->customerName);

        if ($type === DocumentType::Factura && (! $document->isRuc() || $name === '')) {
            throw ValidationException::withMessages(['customer' => 'La factura necesita el RUC y la razón social del cliente.']);
        }

        if ($type === DocumentType::Boleta && ! $document->isIdentified()
            && $sale->totalAmount >= self::identityThreshold($sale->currency)) {
            throw ValidationException::withMessages(['customer' => 'Desde S/ 700 la boleta necesita el DNI y el nombre del cliente.']);
        }

        if ($document->isIdentified() && $name === '') {
            throw ValidationException::withMessages(['customer' => 'Escribe el nombre del cliente.']);
        }

        return [$document, $document->isIdentified() ? mb_substr($name, 0, 255) : PayloadBuilder::GENERIC_CUSTOMER];
    }

    /** Monto (en céntimos) desde el que la boleta debe identificar al cliente. */
    public static function identityThreshold(string $currency): int
    {
        return $currency === 'PEN' ? (int) config('fiscal.boleta_identity_threshold', 70000) : PHP_INT_MAX;
    }
}
