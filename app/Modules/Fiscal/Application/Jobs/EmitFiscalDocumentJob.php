<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Jobs;

use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Application\Contracts\FiscalProviderInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class EmitFiscalDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public readonly int $saleId
    ) {}
    
    /**
     * Exponential backoff delays
     */
    public function backoff(): array
    {
        return [300, 900, 1800, 3600, 7200]; // 5m, 15m, 30m, 1h, 2h 
    }

    public function handle(FiscalProviderInterface $fiscalProvider): void
    {
        $sale = Sale::with(['items.variant', 'customer'])->find($this->saleId);
        
        if (!$sale || $sale->fiscal_status === 'emitido') {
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
            throw new \Exception("SUNAT Emission failed: " . ($result['error'] ?? 'Unknown Error'));
        }
    }
    
    public function failed(\Throwable $exception)
    {
        $sale = Sale::find($this->saleId);
        if ($sale) {
            $sale->update([
                'fiscal_status' => 'error_emision',
                'fiscal_errors' => $exception->getMessage()
            ]);
        }
    }
}
