<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Application\DTOs\RoleData;
use App\Modules\Identity\Domain\Models\Role;

final class CreateRoleAction
{
    public function execute(RoleData $data): Role
    {
        $role = Role::create([
            'name' => $data->name,
            'slug' => $data->slug,
            'is_system' => false,
        ]);

        if (! empty($data->permissionIds)) {
            $role->permissions()->sync($data->permissionIds);
        }

        return $role;
    }
}
