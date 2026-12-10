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
        $branch->users()->sync($userIds);
    }
}
