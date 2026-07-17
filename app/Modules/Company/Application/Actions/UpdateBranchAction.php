<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Application\DTOs\BranchData;
use App\Modules\Company\Domain\Models\Branch;

final class UpdateBranchAction
{
    public function execute(Branch $branch, BranchData $data): Branch
    {
        $branch->update([
            'name' => $data->name,
            'code' => $data->code,
            'address' => $data->address,
            'is_active' => $data->is_active,
        ]);

        return $branch;
    }
}
