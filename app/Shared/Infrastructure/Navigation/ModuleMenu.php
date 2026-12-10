<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Navigation;

use App\Modules\Identity\Domain\Models\User;
use Illuminate\Support\Facades\Route;

final class ModuleMenu
{
    /**
     * Resuelve y filtra los elementos del menú según los permisos del usuario.
     *
     * @return array<int, array{label: string, route: string, icon: string, permission: ?string, order: int}>
     */
    public static function getGroupedItems(User $user): array
    {
        $items = [];
        $files = glob(app_path('Modules/*/menu.php'));

        if ($files === false) {
            return [];
        }

        foreach ($files as $file) {
            $moduleItems = include $file;
            if (is_array($moduleItems)) {
                foreach ($moduleItems as $item) {
                    if (!empty($item['permission']) && !$user->hasPermissionTo($item['permission'])) {
                        continue;
                    }
                    
                    if (Route::has($item['route'])) {
                        $items[] = [
                            'label' => $item['label'],
                            'route' => $item['route'],
                            'icon' => $item['icon'] ?? '',
                            'permission' => $item['permission'] ?? null,
                            'order' => $item['order'] ?? 100,
                            'group' => $item['group'] ?? 'General',
                        ];
                    }
                }
            }
        }

        usort($items, function (array $a, array $b) {
            return $a['order'] <=> $b['order'];
        });

        $grouped = [];
        foreach ($items as $item) {
            $groupName = $item['group'];
            if (!isset($grouped[$groupName])) {
                $grouped[$groupName] = [];
            }
            $grouped[$groupName][] = $item;
        }

        return $grouped;
    }
}
