<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\Models\User;
use Illuminate\Support\Facades\DB;

final class PermissionResolver
{
    /**
     * Cache map: [userId => [permissionKey => bool]]
     *
     * @var array<int, array<string, bool>>
     */
    private static array $cache = [];

    public static function hasPermission(User $user, string $permissionKey): bool
    {
        $userId = $user->id;

        if ($userId === null) {
            return false;
        }

        if (! isset(self::$cache[$userId])) {
            self::loadUserPermissions($user);
        }

        return self::$cache[$userId][$permissionKey] ?? false;
    }

    public static function clearCacheForUser(int $userId): void
    {
        unset(self::$cache[$userId]);
    }

    public static function clearAllCache(): void
    {
        self::$cache = [];
    }

    private static function loadUserPermissions(User $user): void
    {
        $userId = $user->id;
        $permissionsMap = [];

        // 1. Cargamos permisos del rol
        if ($user->role_id !== null) {
            $rolePermissions = DB::table('role_permission')
                ->join('permissions', 'role_permission.permission_id', '=', 'permissions.id')
                ->where('role_permission.role_id', $user->role_id)
                ->pluck('permissions.key')
                ->all();

            foreach ($rolePermissions as $key) {
                $permissionsMap[$key] = true;
            }
        }

        // 2. Cargamos overrides específicos del usuario
        $userPermissions = DB::table('user_permissions')
            ->join('permissions', 'user_permissions.permission_id', '=', 'permissions.id')
            ->where('user_permissions.user_id', $userId)
            ->select('permissions.key', 'user_permissions.type')
            ->get();

        // 3. Aplicamos grants
        foreach ($userPermissions as $up) {
            if ($up->type === 'grant') {
                $permissionsMap[$up->key] = true;
            }
        }

        // 4. Aplicamos denies (tienen la precedencia más alta)
        foreach ($userPermissions as $up) {
            if ($up->type === 'deny') {
                $permissionsMap[$up->key] = false;
            }
        }

        self::$cache[$userId] = $permissionsMap;
    }
}
