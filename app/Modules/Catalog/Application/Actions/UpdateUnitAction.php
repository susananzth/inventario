<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\UnitData;
use App\Modules\Catalog\Domain\Models\Unit;

final class UpdateUnitAction
{
    public function execute(Unit $unit, UnitData $data): Unit
    {
        $unit->update([
            'name' => $data->name,
            'short_name' => $data->short_name,
        ]);

        return $unit;
    }
}
