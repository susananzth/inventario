<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionsSeeder::class,
            RolesSeeder::class,
        ]);

        \App\Modules\Company\Domain\Models\Company::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'InvexPyme Default Company',
                'base_currency' => 'USD',
            ]
        );

        $adminRole = Role::where('slug', 'administrador')->first();

        User::updateOrCreate(
            ['email' => 'admin@invexpyme.com'],
            [
                'name' => 'Administrador Sistema',
                'password' => Hash::make('password'),
                'role_id' => $adminRole?->id,
            ]
        );
    }
}
