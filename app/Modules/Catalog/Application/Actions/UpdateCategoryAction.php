<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\DTOs\CategoryData;
use App\Modules\Catalog\Domain\Models\Category;

final class UpdateCategoryAction
{
    public function execute(Category $category, CategoryData $data): Category
    {
        $category->update([
            'name' => $data->name,
            'parent_id' => $data->parent_id,
        ]);

        return $category;
    }
}
