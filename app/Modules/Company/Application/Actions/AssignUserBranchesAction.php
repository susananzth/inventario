<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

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
        $user->branches()->sync($branchIds);
    }
}
