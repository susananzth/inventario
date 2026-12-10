<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Domain\Models\Branch;

final class ToggleBranchStatusAction
{
    public function execute(Branch $branch): bool
    {
        $branch->is_active = ! $branch->is_active;
        $branch->save();

        return $branch->is_active;
    }
}
