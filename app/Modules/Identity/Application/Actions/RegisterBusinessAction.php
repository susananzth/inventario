<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Modules\Identity\Application\DTOs\RegisterBusinessData;
use App\Modules\Identity\Domain\Models\User;
use App\Shared\Application\Contracts\CompanyRegistrar;
use App\Shared\Application\DTOs\NewCompanyData;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Alta de un negocio nuevo en la versión hospedada: empresa, sucursal principal,
 * roles propios y el dueño como administrador.
 */
final readonly class RegisterBusinessAction
{
    public function __construct(
        private CompanyRegistrar $companies,
        private ProvisionDefaultRolesAction $provisionRoles,
        private TenantContext $tenant,
    ) {}

    public function execute(RegisterBusinessData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $company = $this->companies->register(new NewCompanyData($data->businessName, $data->country));
            $admin = $this->provisionRoles->execute($company->companyId);

            return $this->tenant->runAs($company->companyId, function () use ($data, $company, $admin): User {
                $user = User::query()->create([
                    'company_id' => $company->companyId,
                    'name' => $data->ownerName,
                    'email' => $data->email,
                    'password' => $data->password,
                    'role_id' => $admin->id,
                ]);
                $user->branches()->attach($company->mainBranchId);

                return $user;
            });
        });
    }
}
