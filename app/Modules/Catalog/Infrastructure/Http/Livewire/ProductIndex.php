<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\DeleteProductAction;
use App\Modules\Catalog\Domain\Models\Product;
use App\Shared\Infrastructure\Support\HasDatatable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class ProductIndex extends Component
{
    use HasDatatable;

    public function mount(): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.products.view')) {
            abort(403);
        }
    }

    public function deleteProduct(int $id, DeleteProductAction $action): void
    {
        if (!auth()->user()?->hasPermissionTo('catalog.products.delete')) {
            abort(403);
        }

        $product = Product::findOrFail($id);
        $action->execute($product);
        session()->flash('success', 'Producto eliminado.');
    }

    public function render()
    {
        $query = Product::query()->with(['category', 'baseUnit', 'variants']);

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('brand', 'like', '%' . $this->search . '%');
        }

        $query->orderBy($this->sortColumn ?? 'name', $this->sortDirection);

        return view('livewire.catalog.products-index', [
            'products' => $query->paginate($this->perPage),
        ]);
    }
}
