<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Jobs;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\Services\PayloadBuilder;
use App\Modules\Fiscal\Application\Support\DebitNoteEvent;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\Contracts\FiscalSaleSource;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;
use Throwable;

/**
 * Envía un comprobante ya numerado. Los fallos temporales se reintentan con el mismo número;
 * un rechazo es definitivo (el número queda usado).
 */
#[Tries(5)]
final class SendFiscalDocumentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $documentId,
        public readonly int $companyId,
    ) {}

    /** @return int[] 5 min, 15 min, 30 min, 1 h, 2 h */
    public function backoff(): array
    {
        return [300, 900, 1800, 3600, 7200];
    }

    public function handle(
        FiscalGateway $gateway,
        FiscalSaleSource $sales,
        PayloadBuilder $builder,
        CompanySettingsProvider $company,
        TenantContext $tenant,
    ): void {
        $tenant->runAs($this->companyId, function () use ($gateway, $sales, $builder, $company): void {
            $document = FiscalDocument::query()->find($this->documentId);

            if ($document === null || $document->status !== FiscalStatus::Pending) {
                return;
            }

            $settings = FiscalSetting::current();
            $ruc = (string) $company->current()->fiscalNumber;
            $sale = $document->sale_id !== null ? $sales->find($document->sale_id) : null;

            $problem = $this->configurationProblem($settings, $ruc) ?? ($sale === null ? 'La venta del comprobante ya no existe.' : null);
            if ($problem !== null) {
                $this->markFailed($document, $sales, $problem);

                return;
            }

            if ($document->document_type->isNote()) {
                $reference = $document->reference;

                if ($reference?->status === FiscalStatus::Pending) {
                    throw new RuntimeException('La nota espera a que SUNAT acepte '.$reference->fullNumber().'.');
                }

                if ($reference === null || ! $reference->status->isValid()) {
                    $this->markFailed($document, $sales, 'El comprobante que modifica la nota no está aceptado por SUNAT.');

                    return;
                }
            }

            $return = $document->sale_return_id !== null ? $sales->findReturn($document->sale_return_id) : null;
            $payload = $builder->build($document, $sale, $settings, $ruc, $return);

            $document->update([
                'total_amount' => $payload->totalAmount,
                'taxed_amount' => $payload->taxedAmount,
                'tax_amount' => $payload->taxAmount,
            ]);

            $result = $gateway->send($payload, FiscalCredentials::fromSettings($settings, $ruc));

            $this->store($document, $result, $sales);

            if ($result->retryable) {
                throw new RuntimeException('Envío a SUNAT pendiente: '.$result->description);
            }
        });
    }

    public function failed(Throwable $exception): void
    {
        resolve(TenantContext::class)->runAs($this->companyId, function () use ($exception): void {
            $document = FiscalDocument::query()->find($this->documentId);

            if ($document !== null && $document->status === FiscalStatus::Pending) {
                $this->markFailed($document, resolve(FiscalSaleSource::class), $exception->getMessage());
            }
        });
    }

    private function store(FiscalDocument $document, GatewayResult $result, FiscalSaleSource $sales): void
    {
        $document->fill([
            'attempts' => $document->attempts + 1,
            'response_code' => $result->code,
            'response_description' => $result->description !== null ? mb_substr($result->description, 0, 2000) : null,
            'xml' => $result->xml ?? $document->xml,
            'links' => $result->links ?: $document->links,
            'hash' => $result->hash ?? $document->hash,
        ]);

        if (! $result->retryable && $result->status !== null) {
            $document->fill([
                'status' => $result->status,
                'notes' => $result->notes ?: null,
                'cdr' => $result->cdr,
                'sent_at' => now(),
            ]);
        }

        $document->save();

        if ($document->document_type === DocumentType::DebitNote && $document->status->isValid()) {
            event(DebitNoteEvent::for($document));
        }

        if ($document->sale_id !== null && ! $document->document_type->isNote() && ! $result->retryable) {
            $sales->recordFiscalStatus(
                $document->sale_id,
                $document->status->value,
                $document->document_type->value,
                $document->fullNumber(),
                $document->status->isValid() ? null : $result->code.' - '.$result->description,
            );
        }
    }

    private function markFailed(FiscalDocument $document, FiscalSaleSource $sales, string $reason): void
    {
        $document->update(['status' => FiscalStatus::Failed, 'response_description' => mb_substr($reason, 0, 2000)]);

        if ($document->sale_id !== null && ! $document->document_type->isNote()) {
            $sales->recordFiscalStatus($document->sale_id, FiscalStatus::Failed->value, $document->document_type->value, $document->fullNumber(), $reason);
        }
    }

    private function configurationProblem(FiscalSetting $settings, string $ruc): ?string
    {
        if ($ruc === '' || blank($settings->legal_name)) {
            return 'Faltan el RUC o la razón social del negocio en la configuración de facturación.';
        }

        if ($settings->usesOse()) {
            return blank($settings->ose_url) || blank($settings->ose_token) ? 'Faltan la ruta y el token del OSE en la configuración de facturación.' : null;
        }

        if ($settings->isProduction() && (blank($settings->sol_user) || blank($settings->sol_password) || blank($settings->certificate))) {
            return 'Para emitir en producción faltan el usuario SOL, la clave SOL o el certificado digital.';
        }

        return null;
    }
}
