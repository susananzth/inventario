<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\VariantData;
use App\Modules\Catalog\Domain\Models\Variant;

final class UpdateVariantAction
{
    public function execute(Variant $variant, VariantData $data): Variant
    {
        $variant->update([
            'sku' => $data->sku ?? $variant->sku, // Retain if not provided
            'barcode' => $data->barcode,
            'attributes' => $data->attributes,
        ]);

        return $variant;
    }
}
