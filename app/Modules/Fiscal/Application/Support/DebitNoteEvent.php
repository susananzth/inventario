<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Support;

use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Shared\Domain\Events\DebitNoteRecorded;

/** Arma el evento que Contabilidad usa para registrar (o revertir) una nota de débito. */
final class DebitNoteEvent
{
    public static function for(FiscalDocument $note, bool $reversal = false, ?string $date = null): DebitNoteRecorded
    {
        $taxed = $note->taxed_amount ?? $note->total_amount;

        return new DebitNoteRecorded(
            companyId: $note->company_id,
            documentId: $note->id,
            documentNumber: $note->fullNumber(),
            reasonCode: (string) $note->note_reason_code,
            date: $date ?? $note->issued_at->copy()->setTimezone(config('fiscal.timezone', 'America/Lima'))->toDateString(),
            currency: $note->currency,
            taxedAmount: $taxed,
            taxAmount: $note->tax_amount ?? $note->total_amount - $taxed,
            totalAmount: $note->total_amount,
            reversal: $reversal,
        );
    }
}
