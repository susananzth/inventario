<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\UnitData;
use App\Modules\Catalog\Domain\Models\Unit;

final class CreateUnitAction
{
    public function execute(UnitData $data): Unit
    {
        return Unit::create([
            'name' => $data->name,
            'short_name' => $data->short_name,
        ]);
    }
}
