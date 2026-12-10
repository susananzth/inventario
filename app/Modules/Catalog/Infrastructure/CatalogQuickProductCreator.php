<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\Actions\QuickCreateProductAction;
use App\Shared\Application\Contracts\QuickProductCreator;

final readonly class CatalogQuickProductCreator implements QuickProductCreator
{
    public function __construct(private QuickCreateProductAction $action) {}

    public function create(string $name, float $price, ?string $barcode = null): int
    {
        return $this->action->execute($name, $price, $barcode)->id;
    }
}
