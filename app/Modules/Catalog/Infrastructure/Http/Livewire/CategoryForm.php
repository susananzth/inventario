<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\CreateCategoryAction;
use App\Modules\Catalog\Application\Actions\UpdateCategoryAction;
use App\Modules\Catalog\Application\DTOs\CategoryData;
use App\Modules\Catalog\Domain\Models\Category;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class CategoryForm extends Component
{
    public ?Category $category = null;

    public bool $isEdit = false;

    public string $name = '';

    public ?int $parent_id = null;

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            if (! auth()->user()?->hasPermissionTo('catalog.categories.edit')) {
                abort(403);
            }
            $this->category = Category::findOrFail($id);
            $this->isEdit = true;
            $this->name = $this->category->name;
            $this->parent_id = $this->category->parent_id;
        } else {
            if (! auth()->user()?->hasPermissionTo('catalog.categories.create')) {
                abort(403);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', TenantRule::exists('categories')],
        ];
    }

    public function save(CreateCategoryAction $create, UpdateCategoryAction $update)
    {
        $this->validate();

        if ($this->isEdit && $this->parent_id === $this->category->id) {
            $this->addError('parent_id', 'Una categoría no puede ser padre de sí misma.');

            return;
        }

        $dto = CategoryData::fromArray([
            'name' => $this->name,
            'parent_id' => $this->parent_id,
        ]);

        if ($this->isEdit && $this->category) {
            $update->execute($this->category, $dto);
            session()->flash('success', 'Categoría actualizada.');
        } else {
            $create->execute($dto);
            session()->flash('success', 'Categoría creada.');
        }

        return to_route('catalog.categories');
    }

    public function render()
    {
        $parentsQuery = Category::query()->orderBy('name');
        if ($this->isEdit && $this->category) {
            $parentsQuery->where('id', '!=', $this->category->id);
        }

        return view('livewire.catalog.categories-form', [
            'parents' => $parentsQuery->get(),
        ]);
    }
}
