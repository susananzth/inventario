<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Domain\Models\Branch;

final class DeleteBranchAction
{
    public function execute(Branch $branch): void
    {
        // Add additional logic here if needed (e.g., checking for associated inventories before deleting)
        $branch->delete();
    }
}
