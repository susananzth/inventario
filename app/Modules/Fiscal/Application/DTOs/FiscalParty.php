<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

/** Emisor o receptor del comprobante. */
final readonly class FiscalParty
{
    public function __construct(
        public string $docType,
        public string $docNumber,
        public string $name,
        public ?string $tradeName = null,
        public ?string $address = null,
        public ?string $ubigeo = null,
        public ?string $department = null,
        public ?string $province = null,
        public ?string $district = null,
    ) {}
}
