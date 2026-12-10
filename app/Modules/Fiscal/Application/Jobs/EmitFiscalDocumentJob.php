<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Jobs;

use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Application\Contracts\FiscalProviderInterface;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

#[Tries(5)]
final class EmitFiscalDocumentJob implements ShouldQueue
{
    use Queueable;

    /** Empresa de la venta: el worker no tiene usuario, así que la fija el job. */
    public readonly int $companyId;

    public function __construct(
        public readonly int $saleId,
        ?int $companyId = null,
    ) {
        $this->companyId = $companyId
            ?? (int) Sale::withoutGlobalScopes()->whereKey($saleId)->value('company_id');
    }

    /**
     * Exponential backoff delays
     */
    public function backoff(): array
    {
        return [300, 900, 1800, 3600, 7200]; // 5m, 15m, 30m, 1h, 2h
    }

    public function handle(FiscalProviderInterface $fiscalProvider, TenantContext $tenant): void
    {
        $tenant->runAs($this->companyId, fn () => $this->emit($fiscalProvider));
    }

    private function emit(FiscalProviderInterface $fiscalProvider): void
    {
        $sale = Sale::with(['items.variant.product'])->find($this->saleId);

        if (! $sale || $sale->fiscal_status === 'emitido') {
            return;
        }

        $sale->update(['fiscal_status' => 'pendiente_emision']);

        // Actually emits the document
        $result = $fiscalProvider->emit($sale);

        if ($result['success'] === true) {
            $sale->update([
                'fiscal_status' => 'emitido',
                'fiscal_document_number' => $result['number'] ?? null,
                'fiscal_document_type' => $result['type'] ?? null,
                'fiscal_errors' => null,
            ]);
        } else {
            // Throw exception so Laravel Queue retries it
            // Only update on final failure or we just throw and catch
            throw new \Exception('SUNAT Emission failed: '.($result['error'] ?? 'Unknown Error'));
        }
    }

    public function failed(\Throwable $exception)
    {
        $sale = Sale::withoutGlobalScopes()->where('company_id', $this->companyId)->find($this->saleId);
        if ($sale) {
            $sale->update([
                'fiscal_status' => 'error_emision',
                'fiscal_errors' => $exception->getMessage(),
            ]);
        }
    }
}
