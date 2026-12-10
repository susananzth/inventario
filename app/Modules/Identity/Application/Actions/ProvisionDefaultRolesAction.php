<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Domain\Models\Permission;
use App\Modules\Identity\Domain\Models\Role;
use App\Shared\Infrastructure\Tenancy\TenantContext;

/**
 * Crea los roles de sistema de una empresa (cada empresa tiene los suyos y puede editarlos
 * sin afectar a las demás). Devuelve el rol Administrador, que recibe todos los permisos.
 */
final readonly class ProvisionDefaultRolesAction
{
    /** @var array<string, string> slug => nombre */
    private const array ROLES = [
        'administrador' => 'Administrador',
        'gerente' => 'Gerente',
        'cajero' => 'Cajero',
        'almacenero' => 'Almacenero',
        'contador' => 'Contador',
    ];

    public function __construct(private TenantContext $tenant) {}

    public function execute(int $companyId): Role
    {
        return $this->tenant->runAs($companyId, function () use ($companyId): Role {
            foreach (self::ROLES as $slug => $name) {
                Role::query()->updateOrCreate(
                    ['company_id' => $companyId, 'slug' => $slug],
                    ['name' => $name, 'is_system' => true],
                );
            }

            $admin = Role::query()->where('slug', 'administrador')->firstOrFail();
            $admin->permissions()->sync(Permission::query()->pluck('id')->all());

            return $admin;
        });
    }
}
