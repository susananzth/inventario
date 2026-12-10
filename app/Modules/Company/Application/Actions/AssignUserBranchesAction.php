<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Identity\Domain\Models\User;

final class AssignUserBranchesAction
{
    /**
     * Sincroniza las sucursales asignadas a un usuario específico.
     *
     * @param  array<int>  $branchIds
     */
    public function execute(User $user, array $branchIds): void
    {
        // Solo sucursales de la empresa activa: un id ajeno se descarta.
        $user->branches()->sync(Branch::query()->whereKey($branchIds)->pluck('id')->all());
    }
}
