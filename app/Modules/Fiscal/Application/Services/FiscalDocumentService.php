<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

use App\Modules\Fiscal\Application\Jobs\SendFiscalDocumentJob;
use App\Modules\Fiscal\Application\Jobs\SendVoidingJob;
use App\Modules\Fiscal\Domain\Enums\CreditNoteReason;
use App\Modules\Fiscal\Domain\Enums\DebitNoteReason;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Modules\Fiscal\Domain\Models\FiscalVoiding;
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
        if ($current !== null && ! in_array($current->status, [FiscalStatus::Rejected, FiscalStatus::Voided], true)) {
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

        if ($document === null || in_array($document->status, [FiscalStatus::Rejected, FiscalStatus::Voided], true)) {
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

    public function issueCreditNoteForReturn(int $returnId): void
    {
        $return = $this->sales->findReturn($returnId);
        $invoice = $return !== null ? $this->latestFor($return->saleId) : null;

        // Sin comprobante (o con uno que nunca valió) la devolución no necesita nota.
        if ($return === null || $invoice === null
            || ! in_array($invoice->status, [FiscalStatus::Pending, FiscalStatus::Accepted, FiscalStatus::Observed], true)) {
            return;
        }

        $reason = $return->completesSale ? CreditNoteReason::TotalReturn : CreditNoteReason::ItemReturn;
        $sale = $this->sales->find($return->saleId);

        $this->createNote($invoice, DocumentType::CreditNote, $reason->value, $return->reason ?: $reason->label(), [
            'sale_return_id' => $return->returnId,
            'issued_at' => $return->issuedAt,
            // Provisional: el monto exacto (con el descuento de la venta) lo fija el envío.
            'total_amount' => array_sum(array_map(fn ($l) => $l->lineAmount, $return->lines)),
        ], $sale?->branchId);
    }

    /**
     * Nota de débito sobre un comprobante aceptado (intereses, penalidades, mayor valor).
     *
     * @throws ValidationException
     */
    public function issueDebitNote(FiscalDocument $invoice, DebitNoteReason $reason, string $description, int $amount): FiscalDocument
    {
        $this->assertModifiable($invoice);

        $description = trim($description);
        if ($description === '' || $amount <= 0) {
            throw ValidationException::withMessages(['debit' => 'Escribe el concepto y un monto mayor que cero.']);
        }

        return $this->createNote($invoice, DocumentType::DebitNote, $reason->value, $reason->label(), [
            'issued_at' => now(),
            'total_amount' => $amount,
            'manual_lines' => [['description' => mb_substr($description, 0, 250), 'amount' => $amount]],
        ], null);
    }

    /**
     * Da de baja un comprobante aceptado: comunicación de baja (serie F) o resumen diario de
     * anulación (serie B). Solo dentro del plazo de SUNAT; después se usa una nota de crédito.
     *
     * @throws ValidationException
     */
    public function void(FiscalDocument $document, string $reason): FiscalVoiding
    {
        $this->assertModifiable($document);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['void' => 'Escribe el motivo de la baja.']);
        }

        $timezone = config('fiscal.timezone', 'America/Lima');
        $today = today($timezone);
        $deadline = (int) config('fiscal.void_deadline_days', 7);
        if ($document->issued_at->copy()->setTimezone($timezone)->startOfDay()->addDays($deadline)->isBefore($today)) {
            throw ValidationException::withMessages(['void' => "Pasaron más de {$deadline} días: emite una nota de crédito por anulación."]);
        }

        $hasNotes = FiscalDocument::query()->where('reference_document_id', $document->id)
            ->whereIn('status', [FiscalStatus::Pending, FiscalStatus::Accepted, FiscalStatus::Observed])->exists();
        if ($hasNotes) {
            throw ValidationException::withMessages(['void' => 'El comprobante tiene notas vigentes: anula primero las notas.']);
        }

        return DB::transaction(function () use ($document, $reason, $today): FiscalVoiding {
            $type = $document->seriesPrefix() === 'F' ? FiscalVoiding::TYPE_VOIDED : FiscalVoiding::TYPE_SUMMARY;
            $today = $today->toDateString();
            $sequence = 1 + (int) FiscalVoiding::query()->where('type', $type)->whereDate('issued_on', $today)
                ->lockForUpdate()->max('sequence');

            $voiding = FiscalVoiding::create([
                'type' => $type,
                'issued_on' => $today,
                'sequence' => $sequence,
                'reason' => mb_substr($reason, 0, 100),
                'status' => FiscalStatus::Pending,
            ]);
            $document->update(['voiding_id' => $voiding->id]);

            dispatch(new SendVoidingJob($voiding->id, $document->company_id))->afterCommit();

            return $voiding;
        });
    }

    /** @throws ValidationException */
    private function assertModifiable(FiscalDocument $document): void
    {
        if (! $document->status->isValid()) {
            throw ValidationException::withMessages(['document' => 'Solo se modifica un comprobante aceptado por SUNAT.']);
        }

        $voiding = $document->voiding;
        if ($voiding !== null && $voiding->status !== FiscalStatus::Rejected && $voiding->status !== FiscalStatus::Failed) {
            throw ValidationException::withMessages(['document' => 'El comprobante ya está dado de baja o en proceso de baja.']);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createNote(FiscalDocument $invoice, DocumentType $type, string $reasonCode, string $reason, array $attributes, ?int $branchId): FiscalDocument
    {
        return DB::transaction(function () use ($invoice, $type, $reasonCode, $reason, $attributes, $branchId): FiscalDocument {
            $number = $this->allocator->next($type, $branchId, $invoice->seriesPrefix());

            $note = FiscalDocument::create([
                'sale_id' => $invoice->sale_id,
                'reference_document_id' => $invoice->id,
                'document_type' => $type,
                'series' => $number['series'],
                'number' => $number['number'],
                'currency' => $invoice->currency,
                'customer_doc_type' => $invoice->customer_doc_type,
                'customer_doc_number' => $invoice->customer_doc_number,
                'customer_name' => $invoice->customer_name,
                'note_reason_code' => $reasonCode,
                'note_reason' => mb_substr($reason, 0, 250),
                'status' => FiscalStatus::Pending,
                ...$attributes,
            ]);

            dispatch(new SendFiscalDocumentJob($note->id, $note->company_id))->afterCommit();

            return $note;
        });
    }

    /** Boleta o factura de la venta (las notas también apuntan a la venta, pero no cuentan). */
    private function latestFor(int $saleId): ?FiscalDocument
    {
        return FiscalDocument::query()->where('sale_id', $saleId)
            ->whereIn('document_type', [DocumentType::Factura, DocumentType::Boleta])
            ->latest('id')->first();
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
