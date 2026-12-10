<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tenancy;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Modelo de negocio que pertenece a una empresa: se filtra por la empresa activa
 * y al crearse toma su company_id. Nunca se cambia de empresa después de creado.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('company_id') === null) {
                $model->setAttribute('company_id', resolve(TenantContext::class)->id()
                    ?? throw new RuntimeException('No hay una empresa activa para crear '.$model::class.'.'));
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('company_id') && $model->getOriginal('company_id') !== null) {
                throw new RuntimeException('Un registro no puede cambiar de empresa.');
            }
        });
    }

    public function initializeBelongsToCompany(): void
    {
        $this->mergeFillable(['company_id']);
    }
}
