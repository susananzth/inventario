<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\User;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ==========================================
        // SEEDERS MÍNIMOS PARA FUNCIONAMIENTO
        // ==========================================
        // Estos seeders son estrictamente necesarios para que el sistema inicie,
        // los roles existan, la moneda base aplique y haya un usuario inicial administrador.
        // La empresa va primero: todo lo demás le pertenece.
        Company::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'InvexPyme Default Company',
                'base_currency' => 'PEN',
            ]
        );
        resolve(TenantContext::class)->set(1);

        $this->call([
            PermissionsSeeder::class,
            RolesSeeder::class,
            CurrencySeeder::class,
        ]);

        Branch::updateOrCreate(
            ['id' => 1],
            [
                'company_id' => 1,
                'name' => 'Sucursal Principal',
                'address' => 'Centro',
                'is_active' => true,
            ]
        );
        Branch::updateOrCreate(
            ['id' => 2],
            [
                'company_id' => 1,
                'name' => 'Sucursal Norte',
                'address' => 'Av. Norte 456',
                'is_active' => true,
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

        // ==========================================
        // SEEDERS DE DATOS DE PRUEBA (DATA DUMP)
        // ==========================================
        // Estos seeders aportan data falsa y de pruebas para ver entidades
        // funcionando en el sistema (Catalogos, Promociones, Inventario, etc.)
        $this->call([
            CatalogSeeder::class,
            PromotionsSeeder::class,
            PcgeSeeder::class,
            InventorySeeder::class,
            SalesSeeder::class,
            PurchasesSeeder::class,
        ]);

        $user = User::first();
        $branch = Branch::first();
        if ($user && $branch && ! $user->branches()->where('branch_id', $branch->id)->exists()) {
            $user->branches()->attach($branch->id);
            if (! $user->branches()->where('branch_id', 2)->exists()) {
                $user->branches()->attach(2);
            }
        }
    }
}
