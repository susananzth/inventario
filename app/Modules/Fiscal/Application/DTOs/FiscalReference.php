<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\DTOs;

use App\Modules\Fiscal\Domain\Enums\DocumentType;

/** Comprobante que modifica una nota, con el motivo (catálogo 09 o 10). */
final readonly class FiscalReference
{
    public function __construct(
        public DocumentType $documentType,
        public string $series,
        public int $number,
        public string $reasonCode,
        public string $reason,
    ) {}

    /** F001-123 */
    public function code(): string
    {
        return $this->series.'-'.$this->number;
    }
}
