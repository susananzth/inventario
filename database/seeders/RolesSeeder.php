<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Database\Seeder;

final class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rolesData = [
            [
                'name' => 'Administrador',
                'slug' => 'administrador',
                'is_system' => true,
            ],
            [
                'name' => 'Gerente',
                'slug' => 'gerente',
                'is_system' => true,
            ],
            [
                'name' => 'Cajero',
                'slug' => 'cajero',
                'is_system' => true,
            ],
            [
                'name' => 'Almacenero',
                'slug' => 'almacenero',
                'is_system' => true,
            ],
            [
                'name' => 'Contador',
                'slug' => 'contador',
                'is_system' => true,
            ],
        ];

        foreach ($rolesData as $data) {
            $role = Role::updateOrCreate(['slug' => $data['slug']], $data);

            if ($role->slug === 'administrador') {
                // El administrador obtiene todos los permisos
                $allPermissionIds = Permission::pluck('id')->all();
                $role->permissions()->sync($allPermissionIds);
            }
        }
    }
}
