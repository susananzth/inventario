<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Domain\Models\Category;

final class DeleteCategoryAction
{
    public function execute(Category $category): void
    {
        // Nullify children references to prevent cascading deletions if desired
        $category->children()->update(['parent_id' => null]);
        
        $category->delete();
    }
}
