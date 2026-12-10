<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

use App\Modules\Sales\Domain\Models\Sale;

interface FiscalProviderInterface
{
    /**
     * Emit a fiscal document for the given sale.
     *
     * @return array{
     *     success: bool,
     *     number?: string|null,
     *     type?: string|null,
     *     error?: string|null,
     *     raw_response?: array|string|null
     * }
     */
    public function emit(Sale $sale): array;
}
