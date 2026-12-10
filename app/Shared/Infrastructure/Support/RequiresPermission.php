<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Support;

use App\Shared\Infrastructure\Tenancy\TenantContext;

/**
 * Exige un permiso del usuario autenticado en componentes Livewire.
 *
 * Se llama al inicio de `mount()` y de cada acción pública: las acciones de
 * Livewire son endpoints invocables aunque el botón esté oculto.
 */
trait RequiresPermission
{
    protected function requirePermission(string $permissionKey): void
    {
        if (! auth()->user()?->hasPermissionTo($permissionKey)) {
            abort(403);
        }
    }

    /**
     * Catálogos compartidos por todas las empresas (monedas, plan de cuentas): en la versión
     * hospedada una empresa no puede cambiarlos porque afectaría a las demás.
     */
    protected function requireSharedCatalogEditable(): void
    {
        if (resolve(TenantContext::class)->isMulti()) {
            abort(403, 'Este catálogo es compartido por todos los negocios y no se puede editar.');
        }
    }
}
