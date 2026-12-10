<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Jobs;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalParty;
use App\Modules\Fiscal\Application\DTOs\FiscalReference;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\DTOs\VoidingPayload;
use App\Modules\Fiscal\Application\Services\PayloadBuilder;
use App\Modules\Fiscal\Application\Support\DebitNoteEvent;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Modules\Fiscal\Domain\Models\FiscalVoiding;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use DateTimeImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;
use Throwable;

/**
 * Envía la baja de un comprobante y consulta su ticket hasta que SUNAT la acepte o rechace.
 * Mientras SUNAT la procesa (código 98) el job se vuelve a encolar.
 */
#[Tries(12)]
final class SendVoidingJob implements ShouldQueue
{
    use Queueable;

    /** Segundos entre consultas del ticket. */
    private const int POLL_DELAY = 60;

    public function __construct(
        public readonly int $voidingId,
        public readonly int $companyId,
    ) {}

    /** @return int[] */
    public function backoff(): array
    {
        return [60, 300, 900, 1800, 3600];
    }

    public function handle(
        FiscalGateway $gateway,
        FiscalSaleSource $sales,
        PayloadBuilder $builder,
        CompanySettingsProvider $company,
        TenantContext $tenant,
    ): void {
        $tenant->runAs($this->companyId, function () use ($gateway, $sales, $builder, $company): void {
            $voiding = FiscalVoiding::query()->find($this->voidingId);
            $document = $voiding?->document;

            if ($voiding === null || $document === null || $voiding->status !== FiscalStatus::Pending) {
                return;
            }

            $settings = FiscalSetting::current();
            $ruc = (string) $company->current()->fiscalNumber;
            $payload = $this->payload($voiding, $document, $builder->emitter($settings, $ruc), $company->current()->taxRate);
            $credentials = FiscalCredentials::fromSettings($settings, $ruc);

            $result = $voiding->ticket === null
                ? $gateway->void($payload, $credentials)
                : $gateway->voidStatus($payload, $voiding->ticket, $credentials);

            $voiding->fill([
                'attempts' => $voiding->attempts + 1,
                'ticket' => $result->ticket ?? $voiding->ticket,
                'response_code' => $result->code,
                'response_description' => $result->description !== null ? mb_substr($result->description, 0, 2000) : null,
                'xml' => $result->xml ?? $voiding->xml,
                'cdr' => $result->cdr ?? $voiding->cdr,
            ])->save();

            if ($result->retryable) {
                throw new RuntimeException('Baja pendiente de envío: '.$result->description);
            }

            if ($result->status === FiscalStatus::Pending || $result->status === null) {
                $this->release(self::POLL_DELAY);

                return;
            }

            $this->finish($voiding, $document, $result, $sales);
        });
    }

    public function failed(Throwable $exception): void
    {
        resolve(TenantContext::class)->runAs($this->companyId, function () use ($exception): void {
            FiscalVoiding::query()->whereKey($this->voidingId)->where('status', FiscalStatus::Pending)
                ->update(['status' => FiscalStatus::Failed, 'response_description' => mb_substr($exception->getMessage(), 0, 2000)]);
        });
    }

    private function finish(FiscalVoiding $voiding, FiscalDocument $document, GatewayResult $result, FiscalSaleSource $sales): void
    {
        $accepted = $result->status->isValid();
        $voiding->update(['status' => $accepted ? FiscalStatus::Accepted : $result->status]);

        if (! $accepted) {
            return;
        }

        $document->update(['status' => FiscalStatus::Voided, 'voided_at' => now()]);

        if ($document->document_type === DocumentType::DebitNote) {
            event(DebitNoteEvent::for($document, reversal: true, date: $voiding->issued_on->toDateString()));
        }

        if ($document->sale_id !== null && ! $document->document_type->isNote()) {
            $sales->recordFiscalStatus($document->sale_id, FiscalStatus::Voided->value, $document->document_type->value, $document->fullNumber(), null);
        }
    }

    private function payload(FiscalVoiding $voiding, FiscalDocument $document, FiscalParty $emitter, float $taxRate): VoidingPayload
    {
        $taxed = $document->taxed_amount ?? (int) round($document->total_amount / (1 + $taxRate));
        $reference = $document->reference;

        return new VoidingPayload(
            type: $voiding->type,
            issuedOn: DateTimeImmutable::createFromInterface($voiding->issued_on),
            sequence: $voiding->sequence,
            reason: $voiding->reason,
            emitter: $emitter,
            documentType: $document->document_type,
            series: $document->series,
            number: $document->number,
            documentIssuedAt: DateTimeImmutable::createFromInterface($document->issued_at),
            currency: $document->currency,
            customerDocType: $document->customer_doc_type,
            customerDocNumber: $document->customer_doc_number,
            taxedAmount: $taxed,
            taxAmount: $document->tax_amount ?? $document->total_amount - $taxed,
            totalAmount: $document->total_amount,
            reference: $reference !== null ? new FiscalReference(
                $reference->document_type, $reference->series, $reference->number,
                (string) $document->note_reason_code, (string) $document->note_reason,
            ) : null,
            taxPercent: round($taxRate * 100, 2),
        );
    }
}
