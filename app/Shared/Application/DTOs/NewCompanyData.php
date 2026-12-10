<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

/**
 * Datos mínimos para dar de alta un negocio. El país define moneda e impuesto por defecto.
 */
final readonly class NewCompanyData
{
    public function __construct(
        public string $name,
        public string $country,
        public ?string $fiscalNumber = null,
    ) {}
}
