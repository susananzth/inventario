<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\VariantData;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Variant;
use Illuminate\Support\Str;

final class CreateVariantAction
{
    public function execute(Product $product, VariantData $data): Variant
    {
        $sku = $data->sku;
        
        // Auto-generate SKU if not provided
        if (empty($sku)) {
            $sku = strtoupper(Str::random(10));
        }

        // Generate QR Code system string (In a real system, might be a cryptographically verifiable string)
        $qrCode = uniqid('QR-');

        return $product->variants()->create([
            'sku' => $sku,
            'barcode' => $data->barcode,
            'attributes' => $data->attributes,
            'qr_code' => $qrCode,
        ]);
    }
}
