<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Application\DTOs\BranchData;
use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;

final class CreateBranchAction
{
    public function execute(BranchData $data): Branch
    {
        $company = Company::firstOrFail(); // Assumes company is already created

        return $company->branches()->create([
            'name' => $data->name,
            'code' => $data->code,
            'address' => $data->address,
            'is_active' => $data->is_active,
        ]);
    }
}
