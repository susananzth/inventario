<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\CreateUnitAction;
use App\Modules\Catalog\Application\Actions\UpdateUnitAction;
use App\Modules\Catalog\Application\DTOs\UnitData;
use App\Modules\Catalog\Domain\Models\Unit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class UnitForm extends Component
{
    public ?Unit $unit = null;

    public bool $isEdit = false;

    public string $name = '';

    public string $short_name = '';

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            if (! auth()->user()?->hasPermissionTo('catalog.units.edit')) {
                abort(403);
            }
            $this->unit = Unit::findOrFail($id);
            $this->isEdit = true;
            $this->name = $this->unit->name;
            $this->short_name = $this->unit->short_name;
        } else {
            if (! auth()->user()?->hasPermissionTo('catalog.units.create')) {
                abort(403);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:10'],
        ];
    }

    public function save(CreateUnitAction $create, UpdateUnitAction $update)
    {
        $this->validate();

        $dto = UnitData::fromArray([
            'name' => $this->name,
            'short_name' => $this->short_name,
        ]);

        if ($this->isEdit && $this->unit) {
            $update->execute($this->unit, $dto);
            session()->flash('success', 'Unidad actualizada correctamente.');
        } else {
            $create->execute($dto);
            session()->flash('success', 'Unidad creada correctamente.');
        }

        return redirect()->route('catalog.units');
    }

    public function render()
    {
        return view('livewire.catalog.units-form');
    }
}
