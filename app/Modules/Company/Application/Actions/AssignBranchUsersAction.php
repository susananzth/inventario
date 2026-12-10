<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Domain\Models\Branch;

final class AssignBranchUsersAction
{
    /**
     * Sincroniza los usuarios asignados a una sucursal específica.
     *
     * @param  array<int>  $userIds
     */
    public function execute(Branch $branch, array $userIds): void
    {
        // Solo usuarios de la empresa activa: un id ajeno se descarta.
        $branch->users()->sync($branch->users()->getRelated()->newQuery()->whereKey($userIds)->pluck('id')->all());
    }
}
