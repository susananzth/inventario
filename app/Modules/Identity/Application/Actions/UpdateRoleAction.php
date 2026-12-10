<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Application\DTOs\RoleData;
use App\Modules\Identity\Domain\Models\Role;

final class UpdateRoleAction
{
    public function execute(Role $role, RoleData $data): Role
    {
        $updateData = [
            'name' => $data->name,
        ];

        if (! $role->is_system) {
            $updateData['slug'] = $data->slug;
        }

        $role->update($updateData);

        $role->permissions()->sync($data->permissionIds);

        return $role;
    }
}
