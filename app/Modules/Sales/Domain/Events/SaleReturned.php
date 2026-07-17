<?php

declare(strict_types=1);

namespace App\Modules\Sales\Domain\Events;

use App\Modules\Sales\Domain\Models\SaleReturn;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class SaleReturned
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly SaleReturn $saleReturn)
    {
    }
}
