<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Application\Actions\ProvisionDefaultRolesAction;
use App\Shared\Infrastructure\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

final class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(ProvisionDefaultRolesAction $provision, TenantContext $tenant): void
    {
        $provision->execute($tenant->requireId());
    }
}
