<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Models\FiscalSeries;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Entrega el siguiente correlativo de una serie sin huecos ni repetidos.
 *
 * Bloquea la fila de la serie hasta que termine la transacción de quien llama: dos cajas que
 * venden a la vez esperan su turno, y si la venta se revierte el número vuelve a quedar libre.
 */
final class SeriesAllocator
{
    /**
     * @return array{series: string, number: int}
     */
    public function next(DocumentType $type, ?int $branchId, ?string $notePrefix = null): array
    {
        return DB::transaction(function () use ($type, $branchId, $notePrefix): array {
            $series = $this->lockedSeries($type, $branchId, $type->seriesPrefix($notePrefix));
            $series->last_number++;
            $series->save();

            return ['series' => $series->series, 'number' => $series->last_number];
        });
    }

    /** La serie propia de la sucursal (con la letra que corresponde) o, si no tiene, la de la empresa (se crea la primera vez). */
    private function lockedSeries(DocumentType $type, ?int $branchId, string $prefix): FiscalSeries
    {
        $query = fn () => FiscalSeries::query()
            ->where('document_type', $type->value)
            ->where('series', 'like', $prefix.'%')
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id is null')
            ->orderBy('id')
            ->lockForUpdate();

        $series = $query()->first();

        if ($series !== null) {
            return $series;
        }

        try {
            FiscalSeries::create(['document_type' => $type->value, 'series' => $type->defaultSeries($prefix)]);
        } catch (UniqueConstraintViolationException) {
            // Otra caja la creó al mismo tiempo, o existe pero está desactivada.
        }

        return $query()->first()
            ?? throw new \RuntimeException('No hay una serie activa para '.$type->label().'.');
    }
}
