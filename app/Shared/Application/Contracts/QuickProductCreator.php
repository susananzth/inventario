<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

/**
 * Alta mínima de un producto vendible (nombre, precio, código de barras opcional).
 * Lo implementa el módulo Catalog; lo usa Sales desde el POS.
 */
interface QuickProductCreator
{
    /** @return int Id de la variante creada. */
    public function create(string $name, float $price, ?string $barcode = null): int;
}
