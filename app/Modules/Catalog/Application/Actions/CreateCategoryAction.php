<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\CategoryData;
use App\Modules\Catalog\Domain\Models\Category;

final class CreateCategoryAction
{
    public function execute(CategoryData $data): Category
    {
        return Category::create([
            'name' => $data->name,
            'parent_id' => $data->parent_id,
        ]);
    }
}
