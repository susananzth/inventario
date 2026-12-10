<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Models;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Comprobante electrónico numerado. Guarda el XML firmado y el CDR que devolvió SUNAT.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $sale_id
 * @property DocumentType $document_type
 * @property string $series
 * @property int $number
 * @property Carbon $issued_at
 * @property string $currency
 * @property int $total_amount
 * @property int|null $taxed_amount
 * @property int|null $tax_amount
 * @property string $customer_doc_type
 * @property string $customer_doc_number
 * @property string $customer_name
 * @property FiscalStatus $status
 * @property string|null $response_code
 * @property string|null $response_description
 * @property array<int, string>|null $notes
 * @property string|null $hash
 * @property string|null $xml
 * @property string|null $cdr
 * @property int $attempts
 * @property int|null $reference_document_id
 * @property int|null $sale_return_id
 * @property string|null $note_reason_code
 * @property string|null $note_reason
 * @property array<int, array{description: string, amount: int}>|null $manual_lines
 * @property int|null $voiding_id
 * @property Carbon|null $voided_at
 * @property array<string, string>|null $links
 * @property-read FiscalDocument|null $reference
 * @property-read FiscalVoiding|null $voiding
 */
#[Hidden(['xml', 'cdr'])]
final class FiscalDocument extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'sale_id',
        'reference_document_id',
        'sale_return_id',
        'note_reason_code',
        'note_reason',
        'manual_lines',
        'voiding_id',
        'voided_at',
        'links',
        'document_type',
        'series',
        'number',
        'issued_at',
        'currency',
        'total_amount',
        'taxed_amount',
        'tax_amount',
        'customer_doc_type',
        'customer_doc_number',
        'customer_name',
        'status',
        'response_code',
        'response_description',
        'notes',
        'hash',
        'xml',
        'cdr',
        'attempts',
        'sent_at',
    ];

    protected $casts = [
        'document_type' => DocumentType::class,
        'status' => FiscalStatus::class,
        'number' => 'integer',
        'total_amount' => 'integer',
        'taxed_amount' => 'integer',
        'tax_amount' => 'integer',
        'issued_at' => 'datetime',
        'sent_at' => 'datetime',
        'notes' => 'array',
        'manual_lines' => 'array',
        'links' => 'array',
        'voided_at' => 'datetime',
        'attempts' => 'integer',
    ];

    /** @return BelongsTo<FiscalDocument, $this> */
    public function reference(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reference_document_id');
    }

    /** @return BelongsTo<FiscalVoiding, $this> */
    public function voiding(): BelongsTo
    {
        return $this->belongsTo(FiscalVoiding::class);
    }

    /** Las notas de una boleta van en series que empiezan con B; las de una factura, con F. */
    public function seriesPrefix(): string
    {
        return $this->series[0];
    }

    /** B001-00000123 */
    public function fullNumber(): string
    {
        return $this->series.'-'.str_pad((string) $this->number, 8, '0', STR_PAD_LEFT);
    }

    /** Nombre de archivo que exige SUNAT: RUC-TIPO-SERIE-NUMERO. */
    public function fileName(string $ruc): string
    {
        return $ruc.'-'.$this->document_type->value.'-'.$this->series.'-'.$this->number;
    }
}
