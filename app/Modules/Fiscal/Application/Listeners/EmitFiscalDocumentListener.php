<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Listeners;

use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Fiscal\Application\Jobs\EmitFiscalDocumentJob;
use Illuminate\Contracts\Queue\ShouldQueue;

final class EmitFiscalDocumentListener
{
    /**
     * Dispatch the emitting job for background processing
     */
    public function handle(SaleCreated $event): void
    {
        // Don't block the POS, dispatch job to Queue
        EmitFiscalDocumentJob::dispatch($event->sale->id);
    }
}
