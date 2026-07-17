<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\DeleteCategoryAction;
use App\Modules\Catalog\Domain\Models\Category;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CategoryIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.categories.view')) {
            abort(403);
        }
    }

    public function deleteCategory(int $id, DeleteCategoryAction $action): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.categories.delete')) {
            abort(403);
        }

        $category = Category::findOrFail($id);
        $action->execute($category);
        session()->flash('success', 'Categoría eliminada.');
    }

    public function render()
    {
        $query = Category::query()->with('parent');

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        $query->orderBy($this->sortColumn ?? 'name', $this->sortDirection);

        return view('livewire.catalog.categories-index', [
            'categories' => $query->paginate($this->perPage),
        ]);
    }
}
