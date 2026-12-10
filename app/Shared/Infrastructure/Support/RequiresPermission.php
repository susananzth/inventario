<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Support;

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
}
