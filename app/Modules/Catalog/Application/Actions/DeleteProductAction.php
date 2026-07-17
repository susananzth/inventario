<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Product;

final class DeleteProductAction
{
    public function execute(Product $product): void
    {
        $product->delete();
    }
}
