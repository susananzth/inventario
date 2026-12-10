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
     * @return array<string, list<array<string, mixed>>>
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
                    if (! empty($item['permission']) && ! $user->hasPermissionTo($item['permission'])) {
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
                            'simple' => $item['simple'] ?? null,
                        ];
                    }
                }
            }
        }

        if ($user->isSimpleMode()) {
            return self::simpleMenu($items);
        }

        usort($items, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        $grouped = [];
        foreach ($items as $item) {
            $groupName = $item['group'];
            $grouped[$groupName] ??= [];
            $grouped[$groupName][] = $item;
        }

        return $grouped;
    }

    /**
     * Menú de bodega: solo lo que tiene etiqueta `simple`, con nombres cotidianos y sin grupos.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, list<array<string, mixed>>>
     */
    private static function simpleMenu(array $items): array
    {
        $simple = array_values(array_filter($items, fn (array $item) => $item['simple'] !== null));

        usort($simple, fn (array $a, array $b) => $a['simple']['order'] <=> $b['simple']['order']);

        $simple = array_map(fn (array $item) => [...$item, 'label' => $item['simple']['label']], $simple);

        return $simple === [] ? [] : ['' => $simple];
    }
}
