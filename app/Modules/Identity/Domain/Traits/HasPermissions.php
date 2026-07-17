<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Traits;

use App\Modules\Identity\Application\PermissionResolver;
use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasPermissions
{
    /**
     * Determina si el usuario tiene un permiso específico.
     */
    public function hasPermissionTo(string $permission): bool
    {
        return PermissionResolver::hasPermission($this, $permission);
    }

    /**
     * Relación con el rol asignado.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Relación con los permisos individuales (grants y denies).
     *
     * @return BelongsToMany<Permission, $this>
     */
    public function userPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot('type');
    }
}
