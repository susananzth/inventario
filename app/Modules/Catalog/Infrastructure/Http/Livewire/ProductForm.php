<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\CreateProductAction;
use App\Modules\Catalog\Application\Actions\UpdateProductAction;
use App\Modules\Catalog\Application\DTOs\ProductData;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\Unit;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class ProductForm extends Component
{
    public ?Product $product = null;

    public bool $isEdit = false;

    public string $name = '';

    public ?string $description = null;

    public ?string $brand = null;

    public ?int $category_id = null;

    public ?int $base_unit_id = null;

    // Temporary storage for product_units (array of ['unit_id' => x, 'conversion_factor' => y])
    public array $product_units = [];

    // Simplification for the MVP MVP constraint: Variant generation implicit or single variant UI.
    public ?string $sku = null;

    public ?string $barcode = null;

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            if (! auth()->user()?->hasPermissionTo('catalog.products.edit')) {
                abort(403);
            }
            $this->product = Product::with(['productUnits', 'variants'])->findOrFail($id);
            $this->isEdit = true;
            $this->name = $this->product->name;
            $this->description = $this->product->description;
            $this->brand = $this->product->brand;
            $this->category_id = $this->product->category_id;
            $this->base_unit_id = $this->product->base_unit_id;

            foreach ($this->product->productUnits as $pu) {
                $this->product_units[] = [
                    'unit_id' => $pu->unit_id,
                    'conversion_factor' => $pu->conversion_factor,
                ];
            }

            // For editing, we just map the first variant if the MVP focuses on basic CRUD
            // (A more advanced Variant manager could be a separate component)
            if ($variant = $this->product->variants->first()) {
                $this->sku = $variant->sku;
                $this->barcode = $variant->barcode;
            }

        } else {
            if (! auth()->user()?->hasPermissionTo('catalog.products.create')) {
                abort(403);
            }
            $this->product_units = [];
        }
    }

    public function addProductUnit(): void
    {
        $this->product_units[] = ['unit_id' => '', 'conversion_factor' => '1.0000'];
    }

    public function removeProductUnit(int $index): void
    {
        unset($this->product_units[$index]);
        $this->product_units = array_values($this->product_units);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'brand' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', TenantRule::exists('categories')],
            'base_unit_id' => ['required', TenantRule::exists('units')],
            'product_units' => ['array'],
            'product_units.*.unit_id' => ['required', TenantRule::exists('units')],
            'product_units.*.conversion_factor' => ['required', 'numeric', 'min:0.0001'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function save(CreateProductAction $create, UpdateProductAction $update)
    {
        $this->validate();

        $variantsArray = [];
        if (! empty($this->sku) || ! empty($this->barcode)) {
            $variantsArray[] = [
                'sku' => $this->sku,
                'barcode' => $this->barcode,
                'attributes' => null,
            ];
        }

        $dto = ProductData::fromArray([
            'name' => $this->name,
            'description' => $this->description,
            'brand' => $this->brand,
            'category_id' => $this->category_id,
            'base_unit_id' => $this->base_unit_id,
            'product_units' => $this->product_units,
            'variants' => $variantsArray, // Passed only for creation since update action ignores this array explicitly in MVP
        ]);

        if ($this->isEdit && $this->product) {
            $update->execute($this->product, $dto);

            // Sync the primary variant
            $variant = $this->product->variants()->first();
            if ($variant) {
                $variant->update([
                    'sku' => $this->sku ?: $variant->sku,
                    'barcode' => $this->barcode,
                ]);
            }

            session()->flash('success', 'Producto actualizado.');
        } else {
            $create->execute($dto);
            session()->flash('success', 'Producto creado exitosamente.');
        }

        return to_route('catalog.products');
    }

    public function render()
    {
        return view('livewire.catalog.products-form', [
            'categories' => Category::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }
}
