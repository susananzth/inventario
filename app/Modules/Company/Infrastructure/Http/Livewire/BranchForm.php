<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Http\Livewire;

use App\Modules\Company\Application\Actions\CreateBranchAction;
use App\Modules\Company\Application\Actions\UpdateBranchAction;
use App\Modules\Company\Application\DTOs\BranchData;
use App\Modules\Company\Domain\Models\Branch;
use App\Shared\Infrastructure\Tenancy\TenantRule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class BranchForm extends Component
{
    public ?Branch $branch = null;

    public bool $isEdit = false;

    public string $name = '';

    public ?string $code = null;

    public ?string $address = null;

    public bool $is_active = true;

    public function mount(?int $id = null): void
    {
        if ($id !== null) {
            if (! auth()->user()?->hasPermissionTo('company.branches.edit')) {
                abort(403, 'No tienes permiso para editar sucursales.');
            }
            $this->branch = Branch::findOrFail($id);
            $this->isEdit = true;
            $this->name = $this->branch->name;
            $this->code = $this->branch->code;
            $this->address = $this->branch->address;
            $this->is_active = $this->branch->is_active;
        } else {
            if (! auth()->user()?->hasPermissionTo('company.branches.create')) {
                abort(403, 'No tienes permiso para crear sucursales.');
            }
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];

        if (! $this->isEdit) {
            $rules['code'] = ['nullable', 'string', 'max:50', TenantRule::unique('branches', 'code')];
        } elseif ($this->branch) {
            $rules['code'] = ['nullable', 'string', 'max:50', TenantRule::unique('branches', 'code', $this->branch->id)];
        }

        return $rules;
    }

    public function save(CreateBranchAction $createAction, UpdateBranchAction $updateAction)
    {
        $this->validate();

        $dto = BranchData::fromArray([
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'is_active' => $this->is_active,
        ]);

        if ($this->isEdit && $this->branch) {
            $updateAction->execute($this->branch, $dto);
            session()->flash('success', 'Sucursal actualizada con éxito.');
        } else {
            $createAction->execute($dto);
            session()->flash('success', 'Sucursal creada con éxito.');
        }

        return to_route('company.branches');
    }

    public function render()
    {
        return view('livewire.company.branches-form');
    }
}
