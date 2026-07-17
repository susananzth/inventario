<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Validation\ValidationException;

final class DeleteRoleAction
{
    /**
     * @throws ValidationException
     */
    public function execute(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => ['No se pueden eliminar roles definidos por el sistema.'],
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => ['No se puede eliminar un rol asignado a usuarios activos.'],
            ]);
        }

        $role->delete();
    }
}
