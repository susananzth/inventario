<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tenancy;

use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Empresa activa de la petición, del job o del comando.
 *
 * En modo single la empresa es la única que existe y se resuelve sola (si no hay ninguna, se crea).
 * En modo multi la fija el middleware a partir del usuario autenticado; sin ella no hay empresa activa.
 */
final class TenantContext
{
    private ?int $companyId = null;

    public function id(): ?int
    {
        if ($this->companyId === null && ! $this->isMulti()) {
            $this->companyId = $this->defaultCompanyId();
        }

        return $this->companyId;
    }

    public function requireId(): int
    {
        return $this->id() ?? throw new RuntimeException('No hay una empresa activa.');
    }

    public function set(?int $companyId): void
    {
        $this->companyId = $companyId;
    }

    public function forget(): void
    {
        $this->companyId = null;
    }

    public function isMulti(): bool
    {
        return config('tenancy.mode') === 'multi';
    }

    /**
     * Ejecuta el callback con otra empresa activa y restaura la anterior.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(int $companyId, Closure $callback): mixed
    {
        $previous = $this->companyId;
        $this->companyId = $companyId;

        try {
            return $callback();
        } finally {
            $this->companyId = $previous;
        }
    }

    private function defaultCompanyId(): int
    {
        $id = DB::table('companies')->orderBy('id')->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('companies')->insertGetId([
            'name' => 'Mi negocio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
