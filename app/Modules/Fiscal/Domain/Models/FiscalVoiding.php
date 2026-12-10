<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Models;

use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Baja de un comprobante: comunicación de baja (RA) para facturas y sus notas, o resumen
 * diario con estado «anulado» (RC) para boletas y sus notas. SUNAT la procesa con un ticket.
 *
 * @property int $id
 * @property int $company_id
 * @property string $type
 * @property Carbon $issued_on
 * @property int $sequence
 * @property string $reason
 * @property FiscalStatus $status
 * @property string|null $ticket
 * @property string|null $response_code
 * @property string|null $response_description
 * @property string|null $xml
 * @property string|null $cdr
 * @property int $attempts
 * @property-read FiscalDocument|null $document
 */
#[Hidden(['xml', 'cdr'])]
final class FiscalVoiding extends Model
{
    use BelongsToCompany;

    public const string TYPE_VOIDED = 'RA';

    public const string TYPE_SUMMARY = 'RC';

    protected $fillable = [
        'type',
        'issued_on',
        'sequence',
        'reason',
        'status',
        'ticket',
        'response_code',
        'response_description',
        'xml',
        'cdr',
        'attempts',
    ];

    protected $casts = [
        'issued_on' => 'date',
        'sequence' => 'integer',
        'status' => FiscalStatus::class,
        'attempts' => 'integer',
    ];

    /** @return HasOne<FiscalDocument, $this> */
    public function document(): HasOne
    {
        return $this->hasOne(FiscalDocument::class, 'voiding_id');
    }

    /** RA-20261210-1 */
    public function identifier(): string
    {
        return $this->type.'-'.$this->issued_on->format('Ymd').'-'.$this->sequence;
    }
}
