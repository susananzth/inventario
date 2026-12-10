<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Domain\Models\Permission;
use Illuminate\Database\Seeder;

final class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $files = glob(app_path('Modules/*/permissions.php'));
        $permissions = [];

        foreach ($files as $file) {
            if (file_exists($file)) {
                $modulePermissions = require $file;
                if (is_array($modulePermissions)) {
                    foreach ($modulePermissions as $perm) {
                        $permissions[] = [
                            'key' => $perm['key'],
                            'module' => $perm['module'],
                            'label' => $perm['label'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }
        }

        if (! empty($permissions)) {
            Permission::upsert($permissions, ['key'], ['module', 'label', 'updated_at']);
        }
    }
}
