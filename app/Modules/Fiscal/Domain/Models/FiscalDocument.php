<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Models;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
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
 */
#[Hidden(['xml', 'cdr'])]
final class FiscalDocument extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'sale_id',
        'document_type',
        'series',
        'number',
        'issued_at',
        'currency',
        'total_amount',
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
        'issued_at' => 'datetime',
        'sent_at' => 'datetime',
        'notes' => 'array',
        'attempts' => 'integer',
    ];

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
